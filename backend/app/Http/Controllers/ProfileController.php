<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Edit your profile: name, guild/title, a short bio and an avatar picture.
 *
 * Avatars live on the private "local" disk (storage/app/private/avatars) under a random
 * 40-character name and are served by GET /api/avatars/{file} without a login. That way an
 * <img> tag works in the browser and in the phone app (which cannot send its token with
 * images), and nobody can guess another user's picture address. No `storage:link` needed.
 */
class ProfileController extends Controller
{
    public function update(Request $request): UserResource
    {
        $user = $request->user();
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:20', 'alpha_dash:ascii', Rule::unique('users', 'username')->ignore($user->id)],
            'guild' => ['nullable', 'string', 'max:40'],
            'bio' => ['nullable', 'string', 'max:160'],
        ]);

        $user->update([
            'username' => $data['username'],
            'guild' => filled($data['guild'] ?? null) ? trim($data['guild']) : 'Solo Hunter',
            'bio' => filled($data['bio'] ?? null) ? trim($data['bio']) : null,
        ]);

        return new UserResource($user);
    }

    public function avatar(Request $request): UserResource
    {
        // The app shrinks photos to 512 px before uploading, so this limit is generous.
        $request->validate(['avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $user = $request->user();

        $file = $request->file('avatar');
        $ext = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $path = $file->storeAs('avatars', Str::random(40).'.'.$ext, 'local');

        $this->deleteAvatarFile($user->avatar_path);
        $user->forceFill(['avatar_path' => $path])->save();

        return new UserResource($user);
    }

    public function removeAvatar(Request $request): UserResource
    {
        $user = $request->user();
        $this->deleteAvatarFile($user->avatar_path);
        $user->forceFill(['avatar_path' => null])->save();

        return new UserResource($user);
    }

    /** Public, but only answers for exact random file names. */
    public function show(string $file): BinaryFileResponse
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40}\.(jpg|png|webp)$/', $file), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists("avatars/$file"), 404);

        return response()->file($disk->path("avatars/$file"), ['Cache-Control' => 'public, max-age=31536000, immutable']);
    }

    private function deleteAvatarFile(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }
}
