<?php

namespace App\Http\Controllers;

use App\Models\BodyLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Body tracking: weight (with a smoothed trend, so one salty dinner doesn't look like a disaster),
 * a goal weight, body fat and tape measurements. One row per day; send only what you measured.
 */
class BodyController extends Controller
{
    /** Trend = exponential moving average of the weigh-ins, this much of each new one. */
    public const TREND_ALPHA = 0.25;

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->payload($request));
    }

    /** PUT /api/body/2026-12-10 {weight?, body_fat?, waist?, chest?, arms?, hips?}; null clears one. */
    public function upsert(Request $request, string $date): JsonResponse
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false, 404);
        abort_if(now()->parse($date)->startOfDay()->isFuture(), 422, 'That day has not happened yet.');
        $data = $request->validate([
            'weight' => ['sometimes', 'nullable', 'numeric', 'between:20,400'],
            'body_fat' => ['sometimes', 'nullable', 'numeric', 'between:2,70'],
            'waist' => ['sometimes', 'nullable', 'numeric', 'between:30,250'],
            'chest' => ['sometimes', 'nullable', 'numeric', 'between:30,250'],
            'arms' => ['sometimes', 'nullable', 'numeric', 'between:10,100'],
            'hips' => ['sometimes', 'nullable', 'numeric', 'between:30,250'],
        ]);
        $log = BodyLog::firstOrNew(['user_id' => $request->user()->id, 'date' => $date]);
        $log->fill($data);
        if (collect(BodyLog::MEASURES)->every(fn ($m) => $log->{$m} === null)) {
            $log->exists && $log->delete();
        } else {
            $log->save();
        }

        return response()->json($this->payload($request));
    }

    public function destroy(Request $request, string $date): JsonResponse
    {
        BodyLog::where('user_id', $request->user()->id)->whereDate('date', $date)->delete();

        return response()->json($this->payload($request));
    }

    /** PUT /api/body/goal {goal_weight: 82.5|null} */
    public function goal(Request $request): JsonResponse
    {
        $data = $request->validate(['goal_weight' => ['present', 'nullable', 'numeric', 'between:20,400']]);
        $request->user()->forceFill(['goal_weight' => $data['goal_weight']])->save();

        return response()->json($this->payload($request));
    }

    private function payload(Request $request): array
    {
        $user = $request->user();
        $logs = BodyLog::where('user_id', $user->id)->orderBy('date')->get();

        // The trend line over the weigh-ins.
        $trend = null;
        $series = [];
        foreach ($logs->whereNotNull('weight') as $l) {
            $trend = $trend === null ? $l->weight : $trend + self::TREND_ALPHA * ($l->weight - $trend);
            $series[] = ['date' => $l->date->toDateString(), 'weight' => $l->weight, 'trend' => round($trend, 2)];
        }

        $latest = fn (string $m) => ($l = $logs->whereNotNull($m)->last()) ? ['value' => $l->{$m}, 'date' => $l->date->toDateString()] : null;
        $trendAt = function (int $daysAgo) use ($series) {
            $cut = now()->subDays($daysAgo)->toDateString();
            $before = array_values(array_filter($series, fn ($p) => $p['date'] <= $cut));

            return $before ? end($before)['trend'] : null;
        };
        $now = $series ? end($series)['trend'] : null;
        $was30 = $trendAt(30);
        $was7 = $trendAt(7);

        return [
            'goal_weight' => $user->goal_weight,
            'latest' => collect(BodyLog::MEASURES)->mapWithKeys(fn ($m) => [$m => $latest($m)]),
            'trend' => [
                'now' => $now,
                'week' => $now !== null && $was7 !== null ? round($now - $was7, 2) : null,
                'month' => $now !== null && $was30 !== null ? round($now - $was30, 2) : null,
            ],
            'weights' => array_slice($series, -365),
            'logs' => $logs->sortByDesc('date')->take(60)->map(fn ($l) => ['date' => $l->date->toDateString()] + $l->only(BodyLog::MEASURES))->values(),
        ];
    }
}
