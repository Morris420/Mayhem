<?php

namespace App\Http\Resources;

use App\Support\Progression;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'guild' => $this->guild,
            'bio' => $this->bio,
            // Relative: the web app uses it as-is, the phone app puts its server address in front.
            'avatar_url' => $this->avatar_path ? '/api/avatars/'.basename($this->avatar_path) : null,
            'joined_at' => $this->created_at->toIso8601String(),
            ...Progression::summary($this->xp),
        ];
    }
}
