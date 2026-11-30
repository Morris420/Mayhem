<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->user = User::factory()->create(['username' => 'morrison']);
        $this->actingAs($this->user)->withHeaders(['Origin' => 'http://localhost:5173', 'Accept' => 'application/json']);
    }

    public function test_update_name_guild_and_bio(): void
    {
        $this->putJson('/api/profile', ['username' => 'morrison_x', 'guild' => 'Iron Guild', 'bio' => ' Lifting daily '])
            ->assertOk()->assertJsonPath('data.username', 'morrison_x')->assertJsonPath('data.guild', 'Iron Guild')->assertJsonPath('data.bio', 'Lifting daily');

        // empty guild falls back to the default, empty bio clears it
        $this->putJson('/api/profile', ['username' => 'morrison_x', 'guild' => '', 'bio' => ''])
            ->assertOk()->assertJsonPath('data.guild', 'Solo Hunter')->assertJsonPath('data.bio', null);
    }

    public function test_username_rules(): void
    {
        User::factory()->create(['username' => 'taken']);
        $this->putJson('/api/profile', ['username' => 'taken'])->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->putJson('/api/profile', ['username' => 'no spaces'])->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->putJson('/api/profile', ['username' => 'morrison'])->assertOk(); // keeping your own name is fine
    }

    public function test_avatar_upload_serve_replace_and_remove(): void
    {
        $url = $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg', 600, 600)])
            ->assertOk()->json('data.avatar_url');
        $this->assertMatchesRegularExpression('#^/api/avatars/[A-Za-z0-9]{40}\.jpg$#', $url);

        // served without a login (the phone's <img> has no token)
        auth()->forgetGuards();
        $this->app['auth']->forgetGuards();
        $this->get($url)->assertOk();
        $this->get('/api/avatars/../../.env')->assertNotFound();
        $this->get('/api/avatars/'.str_repeat('a', 40).'.jpg')->assertNotFound();

        $this->actingAs($this->user);
        $new = $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.png')])->assertOk()->json('data.avatar_url');
        $this->assertNotSame($url, $new);
        $this->assertCount(1, Storage::disk('local')->files('avatars')); // the old one was deleted

        $this->deleteJson('/api/profile/avatar')->assertOk()->assertJsonPath('data.avatar_url', null);
        $this->assertCount(0, Storage::disk('local')->files('avatars'));
    }

    public function test_avatar_must_be_an_image(): void
    {
        $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('avatar');
    }

    public function test_dashboard_user_has_avatar_and_bio(): void
    {
        $this->user->update(['bio' => 'hi']);
        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.bio', 'hi')->assertJsonPath('data.avatar_url', null);
    }
}
