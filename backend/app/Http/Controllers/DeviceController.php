<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\AccountKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * How the Android app signs in. There is no login screen: the phone either
 *   - links to an existing account with its account key (POST /device/link), or
 *   - creates a brand-new account in one tap (POST /device/create).
 * Both answer with a Sanctum *bearer token* the app keeps and sends as
 * `Authorization: Bearer ...` on every request (no cookies, no CSRF on the phone).
 */
class DeviceController extends Controller
{
    /** Tiny unauthenticated "are you there?" the app pings on launch. */
    public function health(): JsonResponse
    {
        return response()->json(['ok' => true, 'app' => 'mayhem', 'time' => now()->toIso8601String()]);
    }

    public function create(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['nullable', 'string', 'min:3', 'max:20', 'alpha_dash:ascii', 'unique:users,username'],
            'device_name' => ['nullable', 'string', 'max:60'],
        ]);

        $user = User::create([
            'username' => $data['username'] ?? $this->freeUsername(),
            // Nobody types this; it only exists because the column is required.
            // The account key (below) is how this account signs in anywhere else.
            'password' => Str::random(48),
        ]);
        $key = AccountKey::issue($user);

        return response()->json($this->signedIn($user->refresh(), $data['device_name'] ?? null) + ['key' => $key], 201);
    }

    public function link(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:64'],
            'device_name' => ['nullable', 'string', 'max:60'],
        ]);

        $user = AccountKey::find($data['key']);
        if (! $user) {
            throw ValidationException::withMessages(['key' => ['That account key does not match any hunter. Check it on the web app under Account.']]);
        }

        return response()->json($this->signedIn($user, $data['device_name'] ?? null));
    }

    /** Account page: does a key exist, and which phones are signed in. */
    public function account(Request $request): JsonResponse
    {
        return response()->json($this->accountPayload($request));
    }

    /** (Re)generates the account key. The old key stops working; signed-in phones stay signed in. */
    public function issueKey(Request $request): JsonResponse
    {
        $key = AccountKey::issue($request->user());

        return response()->json(['key' => $key] + $this->accountPayload($request));
    }

    /** Sign one phone out remotely (e.g. a lost phone). */
    public function revoke(Request $request, int $device): JsonResponse
    {
        $request->user()->tokens()->whereKey($device)->delete();

        return response()->json($this->accountPayload($request));
    }

    private function signedIn(User $user, ?string $deviceName): array
    {
        $token = $user->createToken($deviceName ?: 'Phone')->plainTextToken;

        return ['token' => $token, 'user' => (new UserResource($user))->resolve()];
    }

    private function accountPayload(Request $request): array
    {
        $user = $request->user();
        $current = $user->currentAccessToken();
        $currentId = $current instanceof PersonalAccessToken ? $current->id : null;

        return [
            'has_key' => $user->account_key_hash !== null,
            'key_created_at' => $user->account_key_created_at?->toIso8601String(),
            'devices' => $user->tokens()->latest('id')->get()->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'created_at' => $t->created_at?->toIso8601String(),
                'last_used_at' => $t->last_used_at?->toIso8601String(),
                'current' => $t->id === $currentId,
            ])->values(),
        ];
    }

    private function freeUsername(): string
    {
        do {
            $name = 'hunter-'.random_int(1000, 99999);
        } while (User::where('username', $name)->exists());

        return $name;
    }
}
