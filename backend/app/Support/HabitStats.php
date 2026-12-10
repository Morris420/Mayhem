<?php

namespace App\Support;

use App\Models\Habit;
use App\Models\HabitCheck;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Streaks and history for habits.
 *
 * A day "counts" for a habit when it is scheduled (its weekday is on the habit) and on or after the
 * day the habit was created. A day is "done" when the count reached the target. Unscheduled days
 * never break a streak, and today only breaks it once today is over.
 */
class HabitStats
{
    public const HEATMAP_DAYS = 182; // 26 weeks

    /** XP for each day a habit is done, to the habit's skill (Discipline if none). */
    public const DAY_XP = 10;

    /**
     * Everything about one habit for the page: today, streaks, 30-day rate, the heatmap.
     *
     * @param  Collection<string, int>  $counts  date => count, for this habit
     */
    public function summary(Habit $habit, Collection $counts, ?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $from = $habit->created_at ? $habit->created_at->copy()->startOfDay() : $today->copy();
        $done = fn (string $d) => ($counts[$d] ?? 0) >= $habit->target;
        $scheduled = fn (Carbon $d) => $d->gte($from) && $habit->occursOnWeekday($d->isoWeekday());

        // Current streak: walk back from today (today only adds, never breaks).
        $streak = 0;
        $d = $today->copy();
        if (! $done($d->toDateString())) {
            $d->subDay();
        }
        for ($i = 0; $i < 3660 && $d->gte($from); $i++, $d->subDay()) {
            if (! $habit->occursOnWeekday($d->isoWeekday())) {
                continue;
            }
            if (! $done($d->toDateString())) {
                break;
            }
            $streak++;
        }

        // 30-day rate: done / scheduled (today counts only once it is done).
        $sched = 0;
        $hit = 0;
        for ($d = $today->copy()->subDays(29); $d->lte($today); $d->addDay()) {
            if (! $scheduled($d)) {
                continue;
            }
            $ds = $d->toDateString();
            if ($d->eq($today) && ! $done($ds)) {
                continue;
            }
            $sched++;
            $hit += $done($ds) ? 1 : 0;
        }

        $heatmap = [];
        for ($d = $today->copy()->subDays(self::HEATMAP_DAYS - 1); $d->lte($today); $d->addDay()) {
            $ds = $d->toDateString();
            $heatmap[] = ['date' => $ds, 'count' => (int) ($counts[$ds] ?? 0), 'scheduled' => $scheduled($d)];
        }

        $todayStr = $today->toDateString();

        return [
            'today' => [
                'count' => (int) ($counts[$todayStr] ?? 0),
                'done' => $done($todayStr),
                'scheduled' => $habit->occursOnWeekday($today->isoWeekday()),
            ],
            'streak' => $streak,
            'best_streak' => $this->bestStreak($habit, $counts, $from, $today),
            'rate_30' => $sched ? (int) round(100 * $hit / $sched) : null,
            'total' => $counts->filter(fn ($c) => $c >= $habit->target)->count(),
            'heatmap' => $heatmap,
        ];
    }

    /** Longest run of done scheduled days (unscheduled days are skipped, not breaks). */
    public function bestStreak(Habit $habit, Collection $counts, Carbon $from, Carbon $today): int
    {
        $doneDates = $counts->filter(fn ($c) => $c >= $habit->target)->keys()->sort()->values();
        if ($doneDates->isEmpty()) {
            return 0;
        }
        $best = 0;
        $run = 0;
        $d = Carbon::parse($doneDates->first());
        $end = $today->copy();
        for (; $d->lte($end); $d->addDay()) {
            if (! $habit->occursOnWeekday($d->isoWeekday())) {
                continue;
            }
            if (($counts[$d->toDateString()] ?? 0) >= $habit->target) {
                $run++;
                $best = max($best, $run);
            } elseif (! $d->eq($today)) {
                $run = 0;
            }
        }

        return $best;
    }

    /** @return Collection<int, Collection<string, int>> habit id => (date => count) */
    public function countsFor(User $user): Collection
    {
        return HabitCheck::where('user_id', $user->id)->get(['habit_id', 'date', 'count'])
            ->groupBy('habit_id')
            ->map(fn ($rows) => $rows->mapWithKeys(fn ($r) => [$r->date->toDateString() => (int) $r->count]));
    }

    /** For achievements: total done days over all habits, and the best streak of any habit. */
    public function metrics(User $user): array
    {
        $counts = $this->countsFor($user);
        $total = 0;
        $best = 0;
        foreach ($user->habits()->get() as $habit) {
            $c = $counts->get($habit->id, collect());
            $total += $c->filter(fn ($n) => $n >= $habit->target)->count();
            $from = $habit->created_at ? $habit->created_at->copy()->startOfDay() : now()->startOfDay();
            $best = max($best, $this->bestStreak($habit, $c, $from, now()->startOfDay()));
        }

        return ['habit_days' => $total, 'habit_best_streak' => $best];
    }

    /** Done (habit, date) pairs, for skill XP. @return array<int, array{habit: Habit, date: string}> */
    public function doneDays(User $user): array
    {
        $counts = $this->countsFor($user);
        $out = [];
        foreach ($user->habits()->get() as $habit) {
            foreach ($counts->get($habit->id, collect()) as $date => $n) {
                if ($n >= $habit->target) {
                    $out[] = ['habit' => $habit, 'date' => $date];
                }
            }
        }

        return $out;
    }
}
