<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AccountKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The phone app: account keys, bearer tokens, the health ping. */
class DeviceTest extends TestCase
{
    use RefreshDatabase;

    // The app's web view origin (capacitor.config.json): not a Sanctum "stateful" domain,
    // so these requests use bearer tokens only, no session or CSRF.
    private array $phone = ['Origin' => 'https://app.mayhem', 'Accept' => 'application/json'];

    public function test_health_is_public(): void
    {
        $this->getJson('/api/health', $this->phone)->assertOk()->assertJsonPath('ok', true)->assertJsonPath('app', 'mayhem');
    }

    public function test_create_makes_an_account_with_a_key_and_a_working_token(): void
    {
        $res = $this->postJson('/api/device/create', ['device_name' => 'Pixel'], $this->phone)->assertCreated();

        $this->assertMatchesRegularExpression('/^MAYH(-[2-9A-Z]{4}){4}$/', $res->json('key'));
        $this->assertStringStartsWith('hunter-', $res->json('user.username'));

        $this->getJson('/api/user', $this->phone + ['Authorization' => 'Bearer '.$res->json('token')])
            ->assertOk()->assertJsonPath('data.username', $res->json('user.username'));
    }

    public function test_create_can_pick_a_username(): void
    {
        $this->postJson('/api/device/create', ['username' => 'morrison'], $this->phone)->assertCreated()->assertJsonPath('user.username', 'morrison');
        $this->postJson('/api/device/create', ['username' => 'morrison'], $this->phone)->assertUnprocessable()->assertJsonValidationErrors('username');
    }

    public function test_link_with_key_signs_into_the_same_account(): void
    {
        $user = User::factory()->create(['username' => 'morrison']);
        $key = AccountKey::issue($user);

        // forgiving about case, spaces and the prefix
        $typed = strtolower(str_replace('-', ' ', substr($key, 5)));
        $res = $this->postJson('/api/device/link', ['key' => $typed, 'device_name' => 'Pixel'], $this->phone)->assertOk();
        $this->assertSame($user->id, $res->json('user.id'));

        $this->getJson('/api/dashboard', $this->phone + ['Authorization' => 'Bearer '.$res->json('token')])->assertOk();

        $this->postJson('/api/device/link', ['key' => 'MAYH-2222-2222-2222-2222'], $this->phone)->assertUnprocessable()->assertJsonValidationErrors('key');
    }

    public function test_the_hash_is_stored_never_the_key(): void
    {
        $user = User::factory()->create();
        $key = AccountKey::issue($user);
        $this->assertNotSame($key, $user->fresh()->account_key_hash);
        $this->assertArrayNotHasKey('account_key_hash', $user->fresh()->toArray());
    }

    public function test_new_key_replaces_old_one_but_phones_stay_signed_in(): void
    {
        $res = $this->postJson('/api/device/create', [], $this->phone);
        $auth = $this->phone + ['Authorization' => 'Bearer '.$res->json('token')];

        $new = $this->postJson('/api/account/key', [], $auth)->assertOk()->json('key');
        $this->assertNotSame($res->json('key'), $new);

        $this->postJson('/api/device/link', ['key' => $res->json('key')], $this->phone)->assertUnprocessable();
        $this->postJson('/api/device/link', ['key' => $new], $this->phone)->assertOk();
        $this->getJson('/api/user', $auth)->assertOk();
    }

    public function test_account_lists_devices_and_can_sign_one_out(): void
    {
        $user = User::factory()->create();
        $key = AccountKey::issue($user);
        $a = $this->postJson('/api/device/link', ['key' => $key, 'device_name' => 'Pixel'], $this->phone)->json('token');
        $this->postJson('/api/device/link', ['key' => $key, 'device_name' => 'Old phone'], $this->phone);

        $auth = $this->phone + ['Authorization' => 'Bearer '.$a];
        $devices = $this->getJson('/api/account', $auth)->assertOk()->assertJsonPath('has_key', true)->json('devices');
        $this->assertCount(2, $devices);
        $old = collect($devices)->firstWhere('name', 'Old phone');
        $this->assertFalse($old['current']);
        $this->assertTrue(collect($devices)->firstWhere('name', 'Pixel')['current']);

        $this->deleteJson('/api/account/devices/'.$old['id'], [], $auth)->assertOk()->assertJsonCount(1, 'devices');
    }

    public function test_logout_on_the_phone_deletes_its_token(): void
    {
        $res = $this->postJson('/api/device/create', [], $this->phone);
        $auth = $this->phone + ['Authorization' => 'Bearer '.$res->json('token')];

        $this->postJson('/api/logout', [], $auth)->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user', $auth)->assertUnauthorized();
    }

    public function test_web_login_with_account_key(): void
    {
        $user = User::factory()->create(['username' => 'morrison']);
        $key = AccountKey::issue($user);
        $web = ['Origin' => 'http://localhost:5173', 'Accept' => 'application/json'];

        $this->postJson('/api/login', ['key' => 'MAYH-2222-2222-2222-2222'], $web)->assertUnprocessable()->assertJsonValidationErrors('key');
        $this->postJson('/api/login', ['key' => $key], $web)->assertOk()->assertJsonPath('data.username', 'morrison');
        $this->getJson('/api/user', $web)->assertOk();
    }

    public function test_web_user_can_create_a_key_for_their_phone(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withHeaders(['Origin' => 'http://localhost:5173', 'Accept' => 'application/json']);

        $this->getJson('/api/account')->assertOk()->assertJsonPath('has_key', false);
        $key = $this->postJson('/api/account/key')->assertOk()->assertJsonPath('has_key', true)->json('key');
        $this->assertSame($user->id, AccountKey::find($key)->id);
    }
}
