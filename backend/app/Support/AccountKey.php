<?php

namespace App\Support;

use App\Models\User;

/**
 * Account keys replace username/password on the phone.
 *
 * Format: MAYH-XXXX-XXXX-XXXX-XXXX, 16 random characters from a 30-symbol alphabet
 * without look-alikes (no 0/O, 1/I/L, U) = about 78 bits, far too many to guess.
 * Keys are random (not chosen by people), so a fast SHA-256 hash is enough and lets us
 * look a key up with a plain indexed query. bcrypt is only needed for guessable passwords.
 */
class AccountKey
{
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTVWXYZ';

    /** Creates a fresh key for the user, replacing any old one. Returns the plain key (shown once). */
    public static function issue(User $user): string
    {
        $chars = '';
        for ($i = 0; $i < 16; $i++) {
            $chars .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        $key = 'MAYH-'.implode('-', str_split($chars, 4));

        $user->forceFill([
            'account_key_hash' => self::hash($key),
            'account_key_created_at' => now(),
        ])->save();

        return $key;
    }

    /** The user a typed key belongs to, or null. Forgiving about case, spaces and dashes. */
    public static function find(?string $typed): ?User
    {
        $normal = self::normalize($typed);
        if ($normal === null) {
            return null;
        }

        return User::where('account_key_hash', self::hash($normal))->first();
    }

    /** "mayh 7k2q9xwd-m4tr pb6n" -> "MAYH-7K2Q-9XWD-M4TR-PB6N"; null when it cannot be a key. */
    public static function normalize(?string $typed): ?string
    {
        $raw = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $typed));
        if (str_starts_with($raw, 'MAYH')) {
            $raw = substr($raw, 4);
        }
        if (strlen($raw) !== 16) {
            return null;
        }

        return 'MAYH-'.implode('-', str_split($raw, 4));
    }

    private static function hash(string $key): string
    {
        return hash('sha256', $key);
    }
}
