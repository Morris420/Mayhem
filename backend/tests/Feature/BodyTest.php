<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BodyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00'));
        $this->actingAs(User::factory()->create())->withHeaders(['Origin' => 'http://localhost:5173', 'Accept' => 'application/json']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_weigh_ins_make_a_smoothed_trend(): void
    {
        $this->getJson('/api/body')->assertOk()->assertJsonPath('trend.now', null)->assertJsonCount(0, 'weights');
        $this->putJson('/api/body/2026-12-08', ['weight' => 80])->assertOk();
        $this->putJson('/api/body/2026-12-09', ['weight' => 84])->assertOk();
        $r = $this->putJson('/api/body/2026-12-10', ['weight' => 80, 'waist' => 84.5])->assertOk();
        $r->assertJsonCount(3, 'weights')->assertJsonPath('latest.weight.value', 80)->assertJsonPath('latest.waist.value', 84.5);
        // EMA with alpha 0.25: 80 -> 81 -> 80.75: a spike barely moves it.
        $this->assertEqualsWithDelta(80.75, $r->json('trend.now'), 0.001);
        $this->assertEqualsWithDelta(80.75, $r->json('weights.2.trend'), 0.001);
    }

    public function test_partial_updates_clear_and_delete(): void
    {
        $this->putJson('/api/body/2026-12-10', ['weight' => 80, 'body_fat' => 15]);
        $this->putJson('/api/body/2026-12-10', ['body_fat' => null])->assertJsonPath('logs.0.weight', 80)->assertJsonPath('logs.0.body_fat', null);
        $this->putJson('/api/body/2026-12-10', ['weight' => null])->assertJsonCount(0, 'logs'); // nothing left: row gone
        $this->putJson('/api/body/2026-12-09', ['weight' => 81]);
        $this->deleteJson('/api/body/2026-12-09')->assertJsonCount(0, 'logs');
    }

    public function test_goal_validation_and_future(): void
    {
        $this->putJson('/api/body/goal', ['goal_weight' => 85])->assertJsonPath('goal_weight', 85);
        $this->putJson('/api/body/goal', ['goal_weight' => null])->assertJsonPath('goal_weight', null);
        $this->putJson('/api/body/2026-12-11', ['weight' => 80])->assertStatus(422);
        $this->putJson('/api/body/2026-12-10', ['weight' => 5])->assertStatus(422);
        $this->putJson('/api/body/goal', ['goal_weight' => 85]);
        $this->putJson('/api/body/2026-12-10', ['weight' => 90]);
        $this->getJson('/api/dashboard')->assertJsonPath('body.weight', 90)->assertJsonPath('body.goal', 85);
    }
}
