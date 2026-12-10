<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\User;
use Database\Seeders\AchievementSeeder;
use Database\Seeders\SkillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HabitTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SkillSeeder::class);
        $this->seed(AchievementSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00')); // Thursday
        $this->user = User::factory()->create();
        $this->actingAs($this->user)->withHeaders(['Origin' => 'http://localhost:5173', 'Accept' => 'application/json']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** A habit that exists since $daysAgo days ago. */
    private function habit(array $extra = [], int $daysAgo = 40): int
    {
        Carbon::setTestNow(now()->subDays($daysAgo));
        $id = collect($this->postJson('/api/habits', $extra + ['name' => 'Read 20 min'])->assertCreated()->json('habits'))->max('id');
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00'));

        return $id;
    }

    private function check(int $id, ?string $date = null, ?int $count = null)
    {
        return $this->postJson("/api/habits/{$id}/check", array_filter(['date' => $date, 'count' => $count], fn ($v) => $v !== null));
    }

    public function test_create_list_and_today(): void
    {
        $id = $this->habit(['name' => 'Water', 'target' => 8, 'unit' => 'glasses', 'icon' => 'droplet']);
        $r = $this->getJson('/api/habits')->assertOk();
        $r->assertJsonPath('habits.0.name', 'Water')->assertJsonPath('habits.0.target', 8)
            ->assertJsonPath('habits.0.today.count', 0)->assertJsonPath('habits.0.today.done', false)
            ->assertJsonPath('today.due', 1)->assertJsonPath('today.done', 0)
            ->assertJsonCount(182, 'habits.0.heatmap');

        // Taps add one; the habit is done once the target is reached.
        foreach (range(1, 7) as $_) {
            $this->check($id)->assertOk();
        }
        $this->getJson('/api/habits')->assertJsonPath('habits.0.today.count', 7)->assertJsonPath('habits.0.today.done', false);
        $this->check($id)->assertJsonPath('habits.0.today.done', true)->assertJsonPath('today.done', 1);
        // Setting a count directly, and clearing.
        $this->check($id, null, 0)->assertJsonPath('habits.0.today.count', 0);
    }

    public function test_streaks_skip_unscheduled_days_and_today_does_not_break(): void
    {
        // Weekdays only (Mon-Fri). Today is Thursday 10 Dec.
        $id = $this->habit(['weekdays' => [1, 2, 3, 4, 5]]);
        foreach (['2026-12-03', '2026-12-04', '2026-12-07', '2026-12-08', '2026-12-09'] as $d) {
            Habit::find($id)->checks()->create(['user_id' => $this->user->id, 'date' => $d, 'count' => 1]);
        }
        // Thu 3, Fri 4, (weekend skipped), Mon 7, Tue 8, Wed 9 = 5; today not done yet does not break it.
        $this->getJson('/api/habits')->assertJsonPath('habits.0.streak', 5)->assertJsonPath('habits.0.best_streak', 5);
        $this->check($id)->assertJsonPath('habits.0.streak', 6);
    }

    public function test_a_missed_day_breaks_the_streak(): void
    {
        $id = $this->habit();
        foreach (['2026-12-05', '2026-12-06', '2026-12-08', '2026-12-09'] as $d) {
            Habit::find($id)->checks()->create(['user_id' => $this->user->id, 'date' => $d, 'count' => 1]);
        }
        $this->getJson('/api/habits')->assertJsonPath('habits.0.streak', 2)->assertJsonPath('habits.0.best_streak', 2);
    }

    public function test_backfill_window_and_future(): void
    {
        $id = $this->habit();
        $this->check($id, '2026-12-04')->assertOk();
        $this->check($id, '2026-12-01')->assertStatus(422); // more than a week ago
        $this->check($id, '2026-12-11')->assertStatus(422); // tomorrow
    }

    public function test_done_days_give_skill_xp_and_unlock_achievements(): void
    {
        $id = $this->habit();
        $r = $this->check($id)->assertOk();
        $this->assertSame('First Step', collect($r->json('unlocked'))->pluck('name')->first());
        $discipline = collect($this->getJson('/api/skills')->json('skills'))->firstWhere('slug', 'discipline');
        $this->assertSame(10, $discipline['xp']);

        // Undoing the day takes the XP back.
        $this->check($id, null, 0);
        $discipline = collect($this->getJson('/api/skills')->json('skills'))->firstWhere('slug', 'discipline');
        $this->assertSame(0, $discipline['xp']);
    }

    public function test_seven_day_streak_achievement(): void
    {
        $id = $this->habit();
        for ($i = 7; $i >= 1; $i--) {
            Habit::find($id)->checks()->create(['user_id' => $this->user->id, 'date' => now()->subDays($i)->toDateString(), 'count' => 1]);
        }
        $r = $this->check($id);
        $this->assertContains('Seven Days Straight', collect($r->json('unlocked'))->pluck('name')->all());
    }

    public function test_update_archive_order_delete_and_ownership(): void
    {
        $a = $this->habit(['name' => 'A']);
        $b = $this->habit(['name' => 'B']);
        $this->putJson('/api/habits/order', ['ids' => [$b, $a]])->assertJsonPath('habits.0.name', 'B');
        $this->putJson("/api/habits/{$a}", ['target' => 3, 'weekdays' => [1, 2, 3, 4, 5, 6, 7]])
            ->assertJsonPath('habits.1.target', 3)->assertJsonPath('habits.1.weekdays', null);
        $this->putJson("/api/habits/{$a}", ['archived' => true])->assertJsonPath('habits.1.archived', true)->assertJsonPath('today.due', 1);
        $this->deleteJson("/api/habits/{$b}")->assertJsonCount(1, 'habits');

        $other = User::factory()->create();
        $this->actingAs($other)->postJson("/api/habits/{$a}/check")->assertNotFound();
        $this->actingAs($other)->deleteJson("/api/habits/{$a}")->assertNotFound();
    }

    public function test_habits_show_on_dashboard_calendar_and_day(): void
    {
        $id = $this->habit(['name' => 'Stretch']);
        $this->check($id);
        $this->getJson('/api/dashboard')->assertJsonPath('habits.0.name', 'Stretch')->assertJsonPath('habits.0.done', true);
        $days = collect($this->getJson('/api/calendar')->json('days'))->keyBy('date');
        $this->assertSame(['due' => 1, 'done' => 1], $days['2026-12-10']['habits']);
        $this->getJson('/api/days/2026-12-10')->assertJsonPath('habits.0.name', 'Stretch')->assertJsonPath('habits.0.done', true);
    }
}
