<?php

namespace App\Http\Controllers;

use App\Models\GoogleEvent;
use App\Models\GooglePushed;
use App\Support\Google\GoogleCalendarSync;
use App\Support\Google\GoogleClient;
use App\Support\Google\GoogleException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class GoogleController extends Controller
{
    public const STATE_COOKIE = 'google_oauth_state';

    /** Set by start(): this sign-in came from the phone app, so the callback answers with a link back into the app. */
    public const VIA_COOKIE = 'google_oauth_via';

    public function status(Request $request, GoogleClient $google): JsonResponse
    {
        return response()->json($this->payload($request, $google));
    }

    /** Returns the Google sign-in address; the frontend sends the browser there. */
    public function connect(Request $request, GoogleClient $google): JsonResponse
    {
        if (! $google->configured()) {
            return response()->json(['message' => 'Google is not set up yet. Add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to backend/.env first.'], 422);
        }

        $state = \Illuminate\Support\Str::random(40);

        // Phone app: Google blocks sign-in inside an app's web view, so the app opens Chrome.
        // Chrome starts at our /google/start/{state} (which sets the same-browser cookie) and goes on to Google.
        if ($request->boolean('app')) {
            $google->authUrl($request->user(), $state, true);

            return response()->json(['url' => "/api/google/start/$state"]);
        }

        // Also remembered in a short-lived cookie: the callback only accepts it from this same browser.
        return response()->json(['url' => $google->authUrl($request->user(), $state)])
            ->cookie(cookie(self::STATE_COOKIE, $state, 10, '/', null, $request->isSecure(), true, false, 'lax'));
    }

    /** Phone app only: Chrome lands here first, gets the same-browser cookie, then goes on to Google. */
    public function start(Request $request, GoogleClient $google, string $state): Response|RedirectResponse
    {
        $url = $google->appAuthUrl($state);
        if (! $url) {
            return $this->backToApp('error', 'expired');
        }

        $secure = $request->isSecure();

        return redirect()->away($url)
            ->cookie(cookie(self::STATE_COOKIE, $state, 10, '/', null, $secure, true, false, 'lax'))
            ->cookie(cookie(self::VIA_COOKIE, 'app', 10, '/', null, $secure, true, false, 'lax'));
    }

    /** Google sends the browser back here. There is no session on this request, the `state` identifies you. */
    public function callback(Request $request, GoogleClient $google): Response|RedirectResponse
    {
        $viaApp = $request->cookie(self::VIA_COOKIE) === 'app';
        $back = rtrim(config('services.google.frontend'), '/').'/calendar';

        if ($request->query('error') || ! $request->query('code') || ! $request->query('state')) {
            return $viaApp ? $this->backToApp('denied') : redirect($back.'?google=denied');
        }

        try {
            $google->connect($request->query('code'), $request->query('state'), $request->cookie(self::STATE_COOKIE));
        } catch (GoogleException $e) {
            // a short code, never free text: the frontend maps it to its own message
            return $viaApp
                ? $this->backToApp('error', $e->reason)
                : redirect($back.'?'.http_build_query(['google' => 'error', 'reason' => $e->reason]))->withoutCookie(self::STATE_COOKIE);
        }

        return $viaApp ? $this->backToApp('connected') : redirect($back.'?google=connected')->withoutCookie(self::STATE_COOKIE);
    }

    /**
     * The page Chrome shows at the end of a phone sign-in. It opens the app through the
     * mayhem:// link (Chrome sometimes wants a tap for that, hence the button too).
     * The app also re-checks the connection whenever it comes back to the front.
     */
    private function backToApp(string $result, ?string $reason = null): Response
    {
        $link = 'mayhem://google?'.http_build_query(array_filter(['google' => $result, 'reason' => $reason]));
        $title = match ($result) {
            'connected' => 'Google Calendar connected',
            'denied' => 'Sign-in cancelled',
            default => 'Google sign-in failed',
        };
        $text = match ($result) {
            'connected' => 'You can go back to Mayhem now.',
            'denied' => 'Nothing was connected. Go back to Mayhem and try again whenever you like.',
            default => $reason === 'expired' || $reason === 'mismatch'
                ? 'This sign-in link expired. Go back to Mayhem and press Connect again.'
                : 'Google refused the sign-in. Go back to Mayhem and try again.',
        };
        $e = fn ($v) => htmlspecialchars($v, ENT_QUOTES);
        $js = json_encode($link, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_UNESCAPED_SLASHES);

        $html = <<<HTML
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$e($title)}</title></head>
<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0b0e14;color:#e2e8f0;font-family:system-ui,sans-serif;text-align:center">
<div style="padding:24px;max-width:340px">
<h1 style="font-size:20px;margin:0 0 8px">{$e($title)}</h1>
<p style="color:#94a3b8;margin:0 0 24px">{$e($text)}</p>
<a href="{$e($link)}" style="display:inline-block;background:#06b6d4;color:#020617;font-weight:600;padding:12px 20px;border-radius:10px;text-decoration:none">Back to Mayhem</a>
</div>
<script>setTimeout(function(){ location.href = {$js}; }, 300);</script>
</body></html>
HTML;

        return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8'])
            ->withoutCookie(self::STATE_COOKIE)
            ->withoutCookie(self::VIA_COOKIE);
    }

    public function sync(Request $request, GoogleClient $google, GoogleCalendarSync $sync): JsonResponse
    {
        $user = $request->user();
        if (! $user->googleConnection) {
            return response()->json(['message' => 'Google Calendar is not connected.'], 422);
        }

        try {
            $result = $sync->run($user);
        } catch (GoogleException $e) {
            if ($e->status === 409) {
                return response()->json(['message' => $e->getMessage()] + $this->payload($request, $google), 409);
            }
            if ($e->needsReconnect) {
                $user->googleConnection->forceFill(['access_token' => '', 'refresh_token' => null, 'expires_at' => null])->save();
            }

            return response()->json(['message' => $e->getMessage(), 'reconnect' => $e->needsReconnect] + $this->payload($request, $google), 502);
        }

        return response()->json(['result' => $result] + $this->payload($request->setUserResolver(fn () => $user->refresh()), $google));
    }

    public function settings(Request $request, GoogleClient $google): JsonResponse
    {
        $data = $request->validate(['push_enabled' => ['required', 'boolean']]);
        $conn = $request->user()->googleConnection;
        abort_unless($conn, 422, 'Google Calendar is not connected.');
        $conn->update(['push_enabled' => $data['push_enabled']]);

        return response()->json($this->payload($request, $google));
    }

    /** Disconnect. Events already in your Google calendars stay there. */
    public function disconnect(Request $request, GoogleClient $google): JsonResponse
    {
        $user = $request->user();
        if ($conn = $user->googleConnection) {
            $google->revoke($conn);
            $conn->delete();
        }
        GoogleEvent::where('user_id', $user->id)->delete();
        GooglePushed::where('user_id', $user->id)->delete();

        return response()->json($this->payload($request->setUserResolver(fn () => $user->unsetRelation('googleConnection')), $google));
    }

    private function payload(Request $request, GoogleClient $google): array
    {
        $conn = $request->user()->googleConnection()->first();
        $connected = $conn && $conn->access_token !== '' && $conn->access_token !== null;

        return [
            'configured' => $google->configured(),
            'connected' => (bool) $connected,
            'needs_reconnect' => $conn && ! $connected,
            'push_enabled' => $connected ? $conn->push_enabled : true,
            'last_synced_at' => $connected ? $conn->last_synced_at?->toIso8601String() : null,
            'redirect_uri' => config('services.google.redirect'),
            'app_redirect_uri' => $google->redirectUri(true),
        ];
    }
}
