<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Day types (push / pull / legs ...), muscle-ordered lists and exercise notes. */
class GymDayTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-18 10:00:00')); // Wednesday
        $this->user = User::factory()->create();
        $this->actingAs($this->user)->withHeaders(['Origin' => 'http://localhost:5173', 'Accept' => 'application/json']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function add(string $name, string $part, array $days = []): int
    {
        return $this->postJson('/api/gym/exercises', ['name' => $name, 'body_part' => $part, 'weekdays' => $days])->assertCreated()->json('id');
    }

    private function today(): array
    {
        return collect($this->getJson('/api/gym')->json('week.days'))->firstWhere('is_today', true);
    }

    public function test_a_chest_day_lists_every_chest_exercise_not_only_the_scheduled_one(): void
    {
        $bench = $this->add('Bench press', 'chest', [3]);
        $fly = $this->add('Cable fly', 'chest', []);        // not scheduled on any day
        $this->add('Squat', 'legs', [1]);

        $day = $this->today();
        $this->assertSame([$bench, $fly], $day['exercise_ids']);
        $this->assertSame([$bench], $day['scheduled_ids']);
        $this->assertSame(['chest'], $day['body_parts']);
        $this->assertNull($day['focus']);
    }

    public function test_override_turns_a_scheduled_back_day_into_push(): void
    {
        $this->add('Barbell row', 'back', [3]);
        $bench = $this->add('Bench press', 'chest');
        $ohp = $this->add('Overhead press', 'shoulders');
        $push = $this->add('Triceps pushdown', 'triceps');
        $this->add('Biceps curl', 'biceps');
        $legacy = $this->add('Dips', 'arms'); // old catch-all counts as push and pull

        $this->assertSame('Pull', $this->today()['focus_label']); // schedule guess

        $res = $this->putJson('/api/gym/days/2026-11-18', ['focus' => 'push'])->assertOk();
        $day = collect($res->json('week.days'))->firstWhere('is_today', true);
        $this->assertSame('push', $day['focus']);
        $this->assertSame('Push', $day['focus_label']);
        $this->assertSame([$bench, $ohp, $push, $legacy], $day['exercise_ids']); // muscle order
        $this->assertSame(['chest', 'shoulders', 'triceps', 'arms'], $day['body_parts']);

        // change it again (no duplicate row), then back to the schedule
        $this->putJson('/api/gym/days/2026-11-18', ['focus' => 'legs'])->assertOk();
        $this->assertDatabaseCount('gym_day_plans', 1);
        $this->putJson('/api/gym/days/2026-11-18', ['focus' => null])->assertOk();
        $this->assertNull($this->today()['focus']);
        $this->assertDatabaseCount('gym_day_plans', 0);

        $this->putJson('/api/gym/days/2026-11-18', ['focus' => 'toes'])->assertUnprocessable();
        $this->putJson('/api/gym/days/nope', ['focus' => 'push'])->assertNotFound();
    }

    public function test_rest_override_still_shows_what_you_logged(): void
    {
        $bench = $this->add('Bench press', 'chest', [3]);
        $this->postJson("/api/gym/exercises/$bench/logs", ['weight' => 80])->assertOk();
        $this->putJson('/api/gym/days/2026-11-18', ['focus' => 'rest'])->assertOk();

        $this->assertSame([$bench], $this->today()['exercise_ids']);
    }

    public function test_calendar_follows_the_override(): void
    {
        $this->add('Squat', 'legs', []);
        $this->putJson('/api/gym/days/2026-11-18', ['focus' => 'legs'])->assertOk();

        $days = collect($this->getJson('/api/calendar?start=2026-11-16&days=7')->json('days'));
        $this->assertSame(['legs'], $days->firstWhere('date', '2026-11-18')['workout']['body_parts']);
    }

    public function test_exercises_come_grouped_by_muscle(): void
    {
        $this->add('Triceps pushdown', 'triceps');
        $this->add('Incline press', 'chest');
        $this->add('Lateral raise', 'shoulders');
        $this->add('Bench press', 'chest');

        $names = collect($this->getJson('/api/gym')->json('exercises'))->pluck('name')->all();
        $this->assertSame(['Bench press', 'Incline press', 'Lateral raise', 'Triceps pushdown'], $names);
    }

    public function test_note_saves_trims_and_clears(): void
    {
        $id = $this->add('Bench press', 'chest');
        $this->putJson("/api/gym/exercises/$id/note", ['note' => '  seat on 4  '])->assertOk()->assertJsonPath('note', 'seat on 4');
        $this->assertSame('seat on 4', collect($this->getJson('/api/gym')->json('exercises'))->first()['note']);

        // editing the exercise keeps the note
        $this->putJson("/api/gym/exercises/$id", ['name' => 'Bench', 'body_part' => 'chest'])->assertOk();
        $this->assertSame('seat on 4', collect($this->getJson('/api/gym')->json('exercises'))->first()['note']);

        $this->putJson("/api/gym/exercises/$id/note", ['note' => ''])->assertOk()->assertJsonPath('note', null);
        $this->putJson("/api/gym/exercises/$id/note", ['note' => str_repeat('x', 161)])->assertUnprocessable();

        $other = User::factory()->create()->exercises()->create(['name' => 'x', 'body_part' => 'chest']);
        $this->putJson("/api/gym/exercises/{$other->id}/note", ['note' => 'hi'])->assertNotFound();
    }
}
