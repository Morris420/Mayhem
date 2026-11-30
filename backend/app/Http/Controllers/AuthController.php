<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\AccountKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:20', 'alpha_dash:ascii', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ]);

        // No email, no verification: the account exists immediately and we log in.
        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function login(Request $request): UserResource
    {
        // Option 2: sign in with the account key instead of username + password.
        if ($request->filled('key')) {
            $user = AccountKey::find((string) $request->input('key'));
            if (! $user) {
                throw ValidationException::withMessages(['key' => ['That account key does not match any hunter.']]);
            }
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return new UserResource($user);
        }

        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            // Same message for "no such user" and "wrong password" on purpose.
            throw ValidationException::withMessages([
                'username' => ['Invalid hunter ID or passcode.'],
            ]);
        }

        $request->session()->regenerate();

        return new UserResource($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        // The phone app signs in with a bearer token: logging out deletes that token.
        $token = $request->user()?->currentAccessToken();
        if ($token instanceof \Laravel\Sanctum\PersonalAccessToken) {
            $token->delete();

            return response()->json(['message' => 'Logged out']);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
