<?php

use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\PinController;
use App\Http\Controllers\Settings\PrivacyController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SessionController;
use App\Http\Controllers\Settings\TwoFactorAuthenticationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('user-password.edit');

    Route::put('settings/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/Appearance');
    })->name('appearance.edit');

    Route::get('settings/two-factor', [TwoFactorAuthenticationController::class, 'show'])
        ->name('two-factor.show');

    Route::get('settings/sessions', [SessionController::class, 'edit'])->name('sessions.edit');
    Route::delete('settings/sessions/others', [SessionController::class, 'destroyOthers'])
        ->name('sessions.destroy-others');
    Route::delete('settings/sessions/{session}', [SessionController::class, 'destroy'])
        ->name('sessions.destroy');

    Route::get('settings/pin', [PinController::class, 'edit'])->name('pin.edit');
    Route::put('settings/pin', [PinController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('pin.update');
    Route::delete('settings/pin', [PinController::class, 'destroy'])
        ->middleware('throttle:6,1')
        ->name('pin.destroy');

    Route::get('settings/privacy', [PrivacyController::class, 'edit'])->name('privacy.edit');
    Route::get('settings/privacy/export', [PrivacyController::class, 'export'])->name('privacy.export');
    Route::post('settings/privacy/anonymize', [PrivacyController::class, 'anonymize'])
        ->middleware('throttle:3,1')
        ->name('privacy.anonymize');
});
