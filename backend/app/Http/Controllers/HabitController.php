<?php

namespace App\Http\Controllers;

use App\Models\Habit;
use App\Models\HabitCheck;
use App\Models\Skill;
use App\Support\AchievementEngine;
use App\Support\HabitStats;
use App\Support\SkillService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Habits: daily (or some-weekdays) things you check off, with streaks, a heatmap and skill XP.
 *
 * Checking is "set today's count" (or another day within the last week, to catch up), so the
 * phone and the web can both tap without racing: the last write wins and the count is clamped.
 */
class HabitController extends Controller
{
    /** How far back you may still fill in a day you forgot. */
    public const BACKFILL_DAYS = 7;

    public function index(Request $request, HabitStats $stats): JsonResponse
    {
        return response()->json($this->payload($request, $stats));
    }

    public function store(Request $request, HabitStats $stats): JsonResponse
    {
        $data = $this->validated($request);
        $data['sort'] = (int) $request->user()->habits()->max('sort') + 1;
        $request->user()->habits()->create($data);

        return response()->json($this->payload($request, $stats), 201);
    }

    public function update(Request $request, Habit $habit, HabitStats $stats): JsonResponse
    {
        $this->authorizeHabit($request, $habit);
        $data = $this->validated($request, partial: true);
        if ($request->has('archived')) {
            $data['archived_at'] = $request->boolean('archived') ? now() : null;
        }
        $habit->update($data);
        app(SkillService::class)->refresh($request->user()); // a new target can change which days count

        return response()->json($this->payload($request, $stats));
    }

    public function destroy(Request $request, Habit $habit, HabitStats $stats): JsonResponse
    {
        $this->authorizeHabit($request, $habit);
        $habit->delete();
        app(SkillService::class)->refresh($request->user());

        return response()->json($this->payload($request, $stats));
    }

    /** PUT /api/habits/order {ids: [3, 1, 2]} */
    public function order(Request $request, HabitStats $stats): JsonResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];
        $mine = $request->user()->habits()->pluck('id')->all();
        foreach (array_values(array_intersect($ids, $mine)) as $i => $id) {
            Habit::where('id', $id)->update(['sort' => $i + 1]);
        }

        return response()->json($this->payload($request, $stats));
    }

    /**
     * POST /api/habits/{habit}/check {count?: 0..999, date?: Y-m-d}
     * Without count: one more (a tap). count 0 clears the day.
     */
    public function check(Request $request, Habit $habit, HabitStats $stats, AchievementEngine $engine, SkillService $skills): JsonResponse
    {
        $this->authorizeHabit($request, $habit);
        $data = $request->validate([
            'count' => ['nullable', 'integer', 'min:0', 'max:999'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $user = $request->user();
        $date = isset($data['date']) ? now()->parse($data['date'])->startOfDay() : now()->startOfDay();
        abort_if($date->isFuture(), 422, 'That day has not happened yet.');
        abort_if($date->lt(now()->startOfDay()->subDays(self::BACKFILL_DAYS)), 422, 'Only the last week can be filled in.');

        $check = HabitCheck::firstOrNew(['habit_id' => $habit->id, 'date' => $date->toDateString()], ['user_id' => $user->id]);
        $count = array_key_exists('count', $data) && $data['count'] !== null ? $data['count'] : ($check->exists ? $check->count + 1 : 1);
        if ($count <= 0) {
            $check->exists && $check->delete();
        } else {
            $check->count = $count;
            $check->user_id = $user->id;
            $check->save();
        }

        return response()->json($this->payload($request, $stats) + [
            'unlocked' => $engine->evaluate($user),
            'skill_level_ups' => $skills->refresh($user),
        ]);
    }

    private function payload(Request $request, HabitStats $stats): array
    {
        $user = $request->user();
        $counts = $stats->countsFor($user);
        $skills = Skill::orderBy('sort')->get(['id', 'slug', 'name', 'icon']);
        $habits = $user->habits()->with('skill:id,slug,name,icon')->orderBy('sort')->orderBy('id')->get();

        $list = $habits->map(fn (Habit $h) => [
            'id' => $h->id,
            'name' => $h->name,
            'icon' => $h->icon,
            'color' => $h->color,
            'target' => $h->target,
            'unit' => $h->unit,
            'weekdays' => $h->weekdays,
            'skill' => $h->skill?->only(['id', 'slug', 'name', 'icon']),
            'archived' => $h->archived_at !== null,
            'created' => $h->created_at?->toDateString(),
        ] + $stats->summary($h, $counts->get($h->id, collect())))->values();

        $active = $list->where('archived', false);
        $dueToday = $active->filter(fn ($h) => $h['today']['scheduled']);

        return [
            'habits' => $list,
            'today' => [
                'date' => now()->toDateString(),
                'due' => $dueToday->count(),
                'done' => $dueToday->filter(fn ($h) => $h['today']['done'])->count(),
            ],
            'options' => ['icons' => Habit::ICONS, 'colors' => Habit::COLORS, 'skills' => $skills, 'backfill_days' => self::BACKFILL_DAYS, 'xp_per_day' => HabitStats::DAY_XP],
        ];
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';
        $data = $request->validate([
            'name' => [$req, 'string', 'max:60'],
            'icon' => ['sometimes', Rule::in(Habit::ICONS)],
            'color' => ['sometimes', Rule::in(Habit::COLORS)],
            'target' => ['sometimes', 'integer', 'min:1', 'max:999'],
            'unit' => ['sometimes', 'nullable', 'string', 'max:16'],
            'weekdays' => ['sometimes', 'nullable', 'array'],
            'weekdays.*' => ['integer', 'between:1,7'],
            'skill_id' => ['sometimes', 'nullable', 'integer', 'exists:skills,id'],
        ]);
        if (array_key_exists('weekdays', $data) && $data['weekdays'] !== null) {
            $w = array_values(array_unique(array_map('intval', $data['weekdays'])));
            sort($w);
            $data['weekdays'] = count($w) === 7 || count($w) === 0 ? null : $w;
        }

        return $data;
    }

    private function authorizeHabit(Request $request, Habit $habit): void
    {
        abort_unless($habit->user_id === $request->user()->id, 404);
    }
}
