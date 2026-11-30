<?php

namespace App\Support;

use App\Models\Exercise;
use App\Models\ExerciseLog;
use App\Models\GymDayPlan;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * "What is my workout on day X?" - shared by the gym page and the calendar.
 *
 * By default a day trains the body parts of the exercises scheduled on that weekday.
 * You can override any date with a focus (push / pull / legs / chest / ...): then that
 * day trains the focus's body parts instead. Either way the day lists EVERY exercise of
 * those body parts (a chest day shows all your chest exercises), and you log the ones you do.
 */
class GymPlanner
{
    /** Day types you can pick. `parts` must be values of Exercise::BODY_PARTS. */
    public const FOCUS = [
        'push' => ['label' => 'Push', 'parts' => ['chest', 'shoulders', 'triceps', 'arms']],
        'pull' => ['label' => 'Pull', 'parts' => ['back', 'biceps', 'arms']],
        'legs' => ['label' => 'Legs', 'parts' => ['legs', 'core']],
        'chest' => ['label' => 'Chest', 'parts' => ['chest']],
        'back' => ['label' => 'Back', 'parts' => ['back']],
        'shoulders' => ['label' => 'Shoulders', 'parts' => ['shoulders']],
        'arms' => ['label' => 'Arms', 'parts' => ['triceps', 'biceps', 'arms']],
        'upper' => ['label' => 'Upper body', 'parts' => ['chest', 'shoulders', 'triceps', 'back', 'biceps', 'arms']],
        'full' => ['label' => 'Full body', 'parts' => ['chest', 'shoulders', 'triceps', 'back', 'biceps', 'arms', 'legs', 'core']],
        'cardio' => ['label' => 'Cardio', 'parts' => ['cardio']],
        'rest' => ['label' => 'Rest', 'parts' => []],
    ];

    /** For the frontend's day-type buttons. */
    public static function focusOptions(): array
    {
        return collect(self::FOCUS)->map(fn ($f, $key) => ['key' => $key, 'label' => $f['label'], 'parts' => $f['parts']])->values()->all();
    }

    /** @return array<string, array<string, mixed>> keyed by Y-m-d */
    public function days(User $user, CarbonInterface $start, int $days): array
    {
        $exercises = $user->exercises()->get()
            ->sortBy(fn (Exercise $e) => [Exercise::partOrder($e->body_part), mb_strtolower($e->name)])->values();
        $end = $start->copy()->addDays($days - 1);
        $logged = ExerciseLog::where('user_id', $user->id)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->get()->groupBy(fn ($l) => $l->date->toDateString());
        $plans = GymDayPlan::where('user_id', $user->id)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->get()->keyBy(fn ($p) => $p->date->toDateString());

        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i)->startOfDay();
            $key = $date->toDateString();
            $scheduled = $exercises->filter(fn ($e) => $e->occursOnWeekday($date->isoWeekday()));
            $scheduledParts = self::sortParts($scheduled->pluck('body_part')->unique()->all());
            $logs = $logged->get($key, collect());
            $loggedIds = $logs->pluck('exercise_id')->all();

            $focus = $plans->get($key)?->focus;
            $focus = isset(self::FOCUS[$focus]) ? $focus : null;
            $parts = $focus ? self::FOCUS[$focus]['parts'] : $scheduledParts;

            // Every exercise of the day's body parts, plus anything you logged that day anyway.
            $list = $exercises->filter(fn ($e) => in_array($e->body_part, $parts, true) || in_array($e->id, $loggedIds, true));
            // Icons: only body parts that actually have exercises (a push day without triceps shows chest + shoulders).
            $shownParts = self::sortParts($list->pluck('body_part')->unique()->all());

            $out[$key] = [
                'date' => $key,
                'weekday' => $date->isoWeekday(),
                'is_today' => $date->isSameDay(now()),
                'focus' => $focus,                                  // picked by you, or null = follows the schedule
                'focus_label' => $focus ? self::FOCUS[$focus]['label'] : self::guessFocus($scheduledParts),
                'scheduled_parts' => $scheduledParts,
                'body_parts' => $shownParts,
                'exercise_ids' => $list->pluck('id')->values()->all(),
                'scheduled_ids' => $scheduled->pluck('id')->values()->all(),
                'exercises' => $list->count(),
                'logged' => $logs->count(),
                'trained' => $logs->isNotEmpty(),
            ];
        }

        return $out;
    }

    /** "Push" when the schedule only has push muscles, etc. Null when it is a mix (or nothing). */
    public static function guessFocus(array $parts): ?string
    {
        if (! $parts) {
            return null;
        }
        foreach (['push', 'pull', 'legs', 'cardio'] as $key) {
            if (! array_diff($parts, self::FOCUS[$key]['parts'])) {
                return self::FOCUS[$key]['label'];
            }
        }

        return null;
    }

    private static function sortParts(array $parts): array
    {
        usort($parts, fn ($a, $b) => Exercise::partOrder($a) <=> Exercise::partOrder($b));

        return array_values($parts);
    }

    /**
     * Physique stage from how many workouts (distinct training days) you have logged.
     * Five stages; the figure on the dashboard gets visibly bigger with each one.
     */
    public const STAGES = [
        ['stage' => 1, 'name' => 'Beginner', 'sessions' => 0],
        ['stage' => 2, 'name' => 'Lean', 'sessions' => 6],
        ['stage' => 3, 'name' => 'Athletic', 'sessions' => 20],
        ['stage' => 4, 'name' => 'Strong', 'sessions' => 45],
        ['stage' => 5, 'name' => 'Titan', 'sessions' => 90],
    ];

    public static function physique(int $sessions): array
    {
        $current = self::STAGES[0];
        foreach (self::STAGES as $s) {
            if ($sessions >= $s['sessions']) {
                $current = $s;
            }
        }
        $next = self::STAGES[$current['stage']] ?? null; // stage numbers are 1-based, so index == next stage

        return [
            'stage' => $current['stage'],
            'name' => $current['name'],
            'sessions' => $sessions,
            'next' => $next ? [
                'name' => $next['name'],
                'sessions_needed' => $next['sessions'],
                'remaining' => $next['sessions'] - $sessions,
                'pct' => (int) floor(($sessions - $current['sessions']) / ($next['sessions'] - $current['sessions']) * 100),
            ] : null,
            'stages' => self::STAGES,
        ];
    }
}
