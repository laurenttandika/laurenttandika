<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EditLinkController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\ParticipantController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Participant\AccessController;
use App\Http\Controllers\Participant\RegistrationController;
use App\Http\Controllers\Participant\SelfEditController;
use App\Http\Controllers\PublicContributionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');
Route::get('/michango', PublicContributionController::class)->name('contributions.public');

/*
|--------------------------------------------------------------------------
| Participants (shared registration password, no accounts)
|--------------------------------------------------------------------------
*/

Route::get('/jisajili/ingia', [AccessController::class, 'create'])->name('participant.access');
Route::post('/jisajili/ingia', [AccessController::class, 'store'])
    ->middleware('throttle:participant-access')
    ->name('participant.access.store');

Route::middleware('participant.access')->group(function () {
    Route::get('/jisajili', [RegistrationController::class, 'create'])->name('participant.register');
    Route::post('/jisajili', [RegistrationController::class, 'store'])
        ->middleware('throttle:registration')
        ->name('participant.register.store');
    Route::get('/jisajili/mafanikio/{reference}', [RegistrationController::class, 'success'])
        ->where('reference', 'UWK-[A-Z0-9]{6}')
        ->name('participant.success');

    Route::middleware('throttle:participant-edit')->group(function () {
        Route::get('/usajili/hariri/{token}', [SelfEditController::class, 'edit'])->name('participant.edit');
        Route::put('/usajili/hariri/{token}', [SelfEditController::class, 'update'])->name('participant.update');
    });
});

/*
|--------------------------------------------------------------------------
| Administrators (individual accounts, "admin" guard)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [LoginController::class, 'create'])->name('login');
        Route::post('/login', [LoginController::class, 'store'])
            ->middleware('throttle:admin-login')
            ->name('login.store');
    });

    Route::middleware(['auth:admin', 'admin.active'])->group(function () {
        Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/participants', [ParticipantController::class, 'index'])->name('participants.index');
        Route::get('/participants/{participant}', [ParticipantController::class, 'show'])->name('participants.show');
        Route::get('/participants/{participant}/edit', [ParticipantController::class, 'edit'])->name('participants.edit');
        Route::put('/participants/{participant}', [ParticipantController::class, 'update'])->name('participants.update');
        Route::get('/participants/{participant}/document', [ParticipantController::class, 'document'])->name('participants.document');
        Route::post('/participants/{participant}/edit-link', [EditLinkController::class, 'store'])->name('participants.edit-link.store');
        Route::delete('/participants/{participant}/edit-link', [EditLinkController::class, 'destroy'])->name('participants.edit-link.destroy');

        Route::get('/participants/{participant}/payments', [PaymentController::class, 'index'])->name('participants.payments.index');
        Route::post('/participants/{participant}/payments', [PaymentController::class, 'store'])->name('participants.payments.store');
        Route::post('/payments/{payment}/reverse', [PaymentController::class, 'reverse'])->name('payments.reverse');
        Route::post('/payments/{payment}/correct', [PaymentController::class, 'correct'])->name('payments.correct');

        Route::get('/reports', ReportController::class)->name('reports.index');
        Route::get('/exports/excel', [ExportController::class, 'excel'])->name('exports.excel');
        Route::get('/exports/csv', [ExportController::class, 'csv'])->name('exports.csv');
        Route::get('/exports/pdf', [ExportController::class, 'pdf'])->name('exports.pdf');
        Route::get('/exports/payments', [ExportController::class, 'payments'])->name('exports.payments');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::put('/settings/participant-password', [SettingsController::class, 'updateParticipantPassword'])->name('settings.participant-password');

        Route::get('/admins', [AdminUserController::class, 'index'])->name('admins.index');
        Route::post('/admins', [AdminUserController::class, 'store'])->name('admins.store');
        Route::put('/admins/{admin}', [AdminUserController::class, 'update'])->name('admins.update');

        Route::get('/activity', ActivityLogController::class)->name('activity.index');
    });
});
