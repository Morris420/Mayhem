<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BodyController;
use App\Http\Controllers\BriefcaseController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CoachController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DayController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\GymController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\NutritionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

// --- Public -----------------------------------------------------------------
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
// Avatar pictures: random unguessable names, so <img> works without a login (see ProfileController).
Route::get('/avatars/{file}', [ProfileController::class, 'show']);

// Phone app: health ping + sign in with an account key / create an account (answers with a bearer token).
Route::get('/health', [DeviceController::class, 'health']);
Route::post('/device/link', [DeviceController::class, 'link'])->middleware('throttle:10,1');
Route::post('/device/create', [DeviceController::class, 'create'])->middleware('throttle:5,1');
// Phone app: Chrome opens this first so the Google callback can check it is the same browser.
Route::get('/google/start/{state}', [GoogleController::class, 'start']);

// Google redirects the browser here (no session); the one-time `state` token proves who started it.
Route::get('/google/callback', [GoogleController::class, 'callback']);

// Office apps fetch this with a short-lived signature instead of a login (see BriefcaseController::openLink).
Route::get('/briefcase/open/{item}/{filename}', [BriefcaseController::class, 'openSigned'])->middleware('signed')->name('briefcase.open');

// --- Authenticated (Sanctum SPA session) -------------------------------------
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);

    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'avatar'])->middleware('throttle:20,1');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar']);

    Route::get('/account', [DeviceController::class, 'account']);
    Route::post('/account/key', [DeviceController::class, 'issueKey'])->middleware('throttle:10,1');
    Route::delete('/account/devices/{device}', [DeviceController::class, 'revoke']);

    Route::get('/dashboard', [DashboardController::class, 'show']);
    Route::get('/skills', [DashboardController::class, 'skills']);
    Route::get('/calendar', [CalendarController::class, 'show']);

    Route::get('/tasks', [TaskController::class, 'index']);
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::put('/tasks/{task}', [TaskController::class, 'update']);
    Route::put('/tasks/{task}/schedule', [TaskController::class, 'schedule']);
    Route::post('/tasks/{task}/complete', [TaskController::class, 'complete']);
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy']);

    Route::get('/gym', [GymController::class, 'index']);
    Route::post('/gym/starter', [GymController::class, 'starter']);
    Route::post('/gym/exercises', [GymController::class, 'store']);
    Route::put('/gym/exercises/{exercise}', [GymController::class, 'update']);
    Route::delete('/gym/exercises/{exercise}', [GymController::class, 'destroy']);
    Route::post('/gym/exercises/{exercise}/logs', [GymController::class, 'log']);
    Route::delete('/gym/logs/{log}', [GymController::class, 'destroyLog']);
    Route::put('/gym/exercises/{exercise}/note', [GymController::class, 'note']);
    Route::put('/gym/days/{date}', [GymController::class, 'day']);

    Route::get('/habits', [HabitController::class, 'index']);
    Route::post('/habits', [HabitController::class, 'store']);
    Route::put('/habits/order', [HabitController::class, 'order']);
    Route::put('/habits/{habit}', [HabitController::class, 'update']);
    Route::delete('/habits/{habit}', [HabitController::class, 'destroy']);
    Route::post('/habits/{habit}/check', [HabitController::class, 'check']);

    Route::get('/body', [BodyController::class, 'index']);
    Route::put('/body/goal', [BodyController::class, 'goal']);
    Route::put('/body/{date}', [BodyController::class, 'upsert']);
    Route::delete('/body/{date}', [BodyController::class, 'destroy']);

    Route::get('/nutrition', [NutritionController::class, 'index']);
    Route::put('/nutrition/goals', [NutritionController::class, 'goals']);
    Route::get('/nutrition/search', [NutritionController::class, 'search'])->middleware('throttle:30,1');
    Route::post('/nutrition/entries', [NutritionController::class, 'store']);
    Route::put('/nutrition/entries/{entry}', [NutritionController::class, 'update']);
    Route::delete('/nutrition/entries/{entry}', [NutritionController::class, 'destroy']);
    Route::post('/nutrition/meals', [NutritionController::class, 'storeMeal']);
    Route::put('/nutrition/meals/{meal}', [NutritionController::class, 'updateMeal']);
    Route::delete('/nutrition/meals/{meal}', [NutritionController::class, 'destroyMeal']);
    Route::post('/nutrition/meals/{meal}/log', [NutritionController::class, 'logMeal']);
    Route::post('/nutrition/checklist', [NutritionController::class, 'addChecklist']);
    Route::put('/nutrition/checklist/{item}', [NutritionController::class, 'check']);
    Route::delete('/nutrition/checklist/{item}', [NutritionController::class, 'removeChecklist']);

    Route::get('/briefcase', [BriefcaseController::class, 'index']);
    Route::post('/briefcase/folders', [BriefcaseController::class, 'folder']);
    Route::post('/briefcase/links', [BriefcaseController::class, 'link']);
    Route::post('/briefcase/files', [BriefcaseController::class, 'upload']);
    Route::get('/briefcase/{item}/open-link', [BriefcaseController::class, 'openLink']);
    Route::get('/briefcase/{item}/file', [BriefcaseController::class, 'file']);
    Route::post('/briefcase/{item}/replace', [BriefcaseController::class, 'replace']);
    Route::put('/briefcase/{item}', [BriefcaseController::class, 'update']);
    Route::delete('/briefcase/{item}', [BriefcaseController::class, 'destroy']);

    Route::get('/google', [GoogleController::class, 'status']);
    Route::get('/google/connect', [GoogleController::class, 'connect']);
    Route::post('/google/sync', [GoogleController::class, 'sync'])->middleware('throttle:12,1');
    Route::put('/google/settings', [GoogleController::class, 'settings']);
    Route::delete('/google', [GoogleController::class, 'disconnect']);

    Route::get('/coach', [CoachController::class, 'index']);
    Route::put('/coach/profile', [CoachController::class, 'profile']);
    Route::post('/coach/messages', [CoachController::class, 'message'])->middleware('throttle:20,1');
    Route::post('/coach/daily', [CoachController::class, 'daily'])->middleware('throttle:20,1');
    Route::post('/coach/proposals/{proposal}/accept', [CoachController::class, 'accept']);
    Route::post('/coach/proposals/{proposal}/dismiss', [CoachController::class, 'dismiss']);
    Route::delete('/coach', [CoachController::class, 'clear']);

    Route::get('/days/{date}', [DayController::class, 'show']);

    Route::get('/achievements', [AchievementController::class, 'index']);
    Route::post('/achievements', [AchievementController::class, 'store']);
    Route::delete('/achievements/{achievement}', [AchievementController::class, 'destroy']);
});
