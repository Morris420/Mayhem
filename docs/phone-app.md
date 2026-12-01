# Mayhem on your phone (Android app)

The phone app is the same Vue app, wrapped with **Capacitor** into a native Android app.
It talks to the **same Laravel backend and MySQL database** as the web app, which runs on
your Mac. So a workout logged on the phone shows up in the browser and the other way round.

```
 Phone (Mayhem app) ──4G/Wi-Fi──► Tailscale ──► your Mac: tailscale serve ──► php artisan serve ──► XAMPP MySQL
 Browser on the Mac ──────────── localhost:5173 (Vite) ───────────────────────┘
```

**Tailscale** is a free private network between your own devices. Your Mac gets an
address like `https://morrisons-macbook.tail1234.ts.net` that only your devices can open,
from anywhere (the gym too), with a real https certificate. Nothing is opened to the internet.

---

## One-time setup (about 15 minutes)

### 1. Tailscale on the Mac and the phone
1. Mac: install from <https://tailscale.com/download/mac>, sign in (Google sign-in is fine).
2. Phone: install **Tailscale** from the Play Store, sign in with **the same account**, and switch it on.
3. Admin console <https://login.tailscale.com/admin/dns>: turn on **MagicDNS** and **HTTPS Certificates**.

### 2. Pull, install, start the server
```bash
git pull
cd frontend && npm install && cd ..
./scripts/mayhem-phone-server.sh
```
Start MySQL in XAMPP first. The script runs the new migration (account keys), keeps the Mac
awake and prints your **phone app server address**. Leave it running. It replaces the
`php artisan serve` you used to run, and the web app (`npm run dev`) keeps working with it.

### 3. Make an account key (web app)
Open <http://localhost:5173>, log in as usual, open **Account** (key icon in the nav), press
**Create account key** and copy it somewhere safe (a password manager, or a note).
For safety the server only stores a fingerprint, so it can only show you the key this once.
Lost it? Make a new one; phones that are already signed in stay signed in.

You can now also log in on the web with that key ("Sign in with an account key instead").

### 4. Install the app
Every push to `main` makes GitHub build a new APK (Actions tab → "Android app", about 5 minutes).
On the phone open:

**<https://github.com/Morris420/Mayhem/releases/latest/download/mayhem.apk>**

Android asks to allow installing apps from Chrome once: allow it, then install.
Updates: open the same link again; it installs over the old version and keeps you signed in.

### 5. First launch
- **Server address**: the `https://…ts.net` address the script printed.
- **Link account** → paste the account key → **Link this phone**.

Done. From now on the app opens straight to your dashboard.

---

## Google Calendar in the app
Google does not allow sign-in inside an app's built-in browser, so **Connect Google Calendar**
opens Chrome. After you approve, a page says "Back to Mayhem" and sends you back to the app.

Extra one-time setup:
1. `backend/.env`: add the line the script prints, e.g.
   `GOOGLE_APP_REDIRECT_URI=https://morrisons-macbook.tail1234.ts.net/api/google/callback`
2. Google Cloud Console → **Credentials** → your OAuth client → **Authorized redirect URIs**:
   add the same address (keep the localhost one for the web app).
3. Restart the script.

Already connected Google on the web? Then it is connected on the phone too: it is one account.

---

## When something is off
| The app says | Check |
| --- | --- |
| **No internet** | Wi-Fi / mobile data on the phone. |
| **Can't reach your server** | Tailscale switched on on the phone? Mac awake, Tailscale running, script running? |
| **Wrong address** | The server address in the app (Account → This phone, or "Change server address"). |
| Setup: "account key does not match" | Typo, or a newer key replaced it. Make a new one on the web (Account). |

**Keeping the Mac reachable**: the script prevents idle sleep while it runs, but a MacBook
still sleeps when you **close the lid** (unless an external display is connected). Leave it
open and plugged in while you are at the gym. A home NAS later fixes this for good:
run the same backend there, put Tailscale on it, and change the server address in the app.

---

## Gym days and profile (added 30 Nov, evening)
- **Day type**: on the Gym page pick a day, then *Schedule* or Push / Pull / Legs / Chest / ... A day
  lists **every** exercise of its muscles, grouped chest → shoulders → triceps → back → biceps → legs → core → cardio.
  Stored per date in `gym_day_plans`; logic in `GymPlanner::days()` (also feeds the calendar icons).
- **Biceps / triceps** are now separate body parts. Old "Arms" exercises show on push *and* pull days;
  edit them to Biceps or Triceps to sort them properly.
- **Notes**: the pencil line on each exercise card, saved when you leave the field (`PUT /gym/exercises/{id}/note`).
- **Profile** (key/person icon): name, guild/title, one-line bio and a photo. Photos are shrunk to 512 px on
  the device, stored in `storage/app/private/avatars` and served from `/api/avatars/{random name}`.
- **Phone layout**: no pinch-zoom; header and tab bar are fixed and only the page in between scrolls.

## My meals and app updates (added 1 Dec)
- **Meals tab** in Add food: save a meal you eat often (name, what's in it, kcal, protein), then **Add** logs one
  portion. In the day's list a meal shows as portions (1 ×, 1.5 ×). "Fill in from this day's list" adds up the
  foods you logged, so you can log the ingredients once and save them as a meal. Table `meal_presets`;
  logged meals are normal `meal_entries` with `is_meal = true` and grams = portions × 100.
- **Updates**: the app checks GitHub on launch and shows "Update 1.0.x is available → Install". Your version is
  under Profile → This phone. (Versions before 1.0.5 do not have this yet: install 1.0.5 once by hand.)

## How it works (for reference)
- **No login on the phone.** `POST /api/device/link` (account key) or `POST /api/device/create`
  (new account) returns a **Sanctum bearer token**. The app stores it with Capacitor Preferences
  and sends `Authorization: Bearer …` on every request. No cookies or CSRF on the phone.
  Code: `backend/app/Http/Controllers/DeviceController.php`, `frontend/src/stores/auth.js`.
- **Account keys** (`MAYH-XXXX-XXXX-XXXX-XXXX`, about 78 random bits) are stored as a SHA-256
  hash only. `backend/app/Support/AccountKey.php`.
- **Connection check**: on launch and whenever the app comes back to the front, it checks
  the network (Capacitor Network) and pings `GET /api/health`. `frontend/src/lib/nativeShell.js`, `App.vue`.
- **App vs browser** in the frontend: `isNative` from `src/lib/native.js`. The app has a Setup
  page instead of login/register, bottom tabs instead of the top nav, and no Briefcase.
- **Google in the app**: `GET /api/google/connect?app=1` → Chrome opens `/api/google/start/{state}`
  (sets the same-browser cookie) → Google → `/api/google/callback` → page with a `mayhem://google?…`
  link → `appUrlOpen` in the app → Calendar page. `GoogleController::start/backToApp`.
- **The app's web origin** is `https://app.mayhem` (`frontend/capacitor.config.json`). It is in
  `config/cors.php` and deliberately *not* a Sanctum stateful domain.
- **Building locally** (optional, needs Android Studio): `cd frontend && npm run build && npx cap sync android && npx cap open android`.
- **Signing**: CI signs with `frontend/android/app/mayhem-debug.keystore` (committed, password
  `android`) so updates install over each other. For a private key, add repository secrets
  `MAYHEM_KEYSTORE_BASE64` (base64 of a keystore with alias `mayhem`) and `MAYHEM_KEYSTORE_PASSWORD`;
  you must uninstall the app once when switching keys.
