<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** "My meals": meals you eat often, with totals worked out once, logged in one tap. */
class MealPresetTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00'));
        $this->user = User::factory()->create();
        $this->actingAs($this->user)->withHeaders(['Origin' => 'http://localhost:5173', 'Accept' => 'application/json']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function breakfast(): int
    {
        return $this->postJson('/api/nutrition/meals', [
            'name' => ' Standard yoghurt breakfast ', 'description' => 'Skyr 250 g, whey 30 g, oats 60 g, banana',
            'kcal' => 620, 'protein' => 58.5,
        ])->assertCreated()->json('meals.0.id');
    }

    public function test_create_and_list(): void
    {
        $this->breakfast();
        $this->getJson('/api/nutrition')->assertOk()
            ->assertJsonPath('meals.0.name', 'Standard yoghurt breakfast')
            ->assertJsonPath('meals.0.kcal', 620)->assertJsonPath('meals.0.protein', 58.5);
    }

    public function test_logging_a_meal_counts_toward_the_day(): void
    {
        $id = $this->breakfast();
        $res = $this->postJson("/api/nutrition/meals/$id/log", [])->assertCreated();
        $res->assertJsonPath('totals.kcal', 620)->assertJsonPath('totals.protein', 58.5)
            ->assertJsonPath('entries.0.is_meal', true)->assertJsonPath('entries.0.portions', 1);

        // one and a half portions
        $entry = $res->json('entries.0.id');
        $this->putJson("/api/nutrition/entries/$entry", ['grams' => 150])->assertOk()
            ->assertJsonPath('totals.kcal', 930)->assertJsonPath('entries.0.portions', 1.5);

        $this->postJson("/api/nutrition/meals/$id/log", ['portions' => 0.5])->assertCreated()->assertJsonPath('totals.kcal', 1240);
    }

    public function test_edit_and_delete_keep_history(): void
    {
        $id = $this->breakfast();
        $this->postJson("/api/nutrition/meals/$id/log", [])->assertCreated();

        $this->putJson("/api/nutrition/meals/$id", ['name' => 'Big breakfast', 'kcal' => 800, 'protein' => 60])->assertOk()
            ->assertJsonPath('meals.0.name', 'Big breakfast')->assertJsonPath('meals.0.description', null);
        // what you already ate does not change
        $this->getJson('/api/nutrition')->assertJsonPath('totals.kcal', 620);

        $this->deleteJson("/api/nutrition/meals/$id")->assertOk()->assertJsonCount(0, 'meals')
            ->assertJsonPath('totals.kcal', 620)->assertJsonPath('entries.0.is_meal', true);
    }

    public function test_validation_and_privacy(): void
    {
        $this->postJson('/api/nutrition/meals', ['name' => '', 'kcal' => -1, 'protein' => 900])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'kcal', 'protein']);

        $theirs = User::factory()->create()->mealPresets()->create(['name' => 'x', 'kcal' => 1, 'protein' => 1]);
        $this->postJson("/api/nutrition/meals/{$theirs->id}/log", [])->assertNotFound();
        $this->putJson("/api/nutrition/meals/{$theirs->id}", ['name' => 'y', 'kcal' => 1, 'protein' => 1])->assertNotFound();
        $this->deleteJson("/api/nutrition/meals/{$theirs->id}")->assertNotFound();
    }
}
