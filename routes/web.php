<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\EventParticipantController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\ParticipantController;
use App\Http\Controllers\Admin\ParticipantImportController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Member\AccountController;
use App\Http\Controllers\Member\EventController as MemberEventController;
use App\Http\Controllers\Member\JoinController;
use App\Http\Controllers\Member\PasswordController;
use App\Http\Controllers\Member\ProfileController;
use App\Http\Controllers\Member\SessionController;
use App\Http\Controllers\Member\SignupController;
use App\Http\Controllers\PublicEventController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');
Route::redirect('/michango', '/');
Route::get('/matukio/{event:slug}', [PublicEventController::class, 'show'])->name('events.show');

/*
|--------------------------------------------------------------------------
| Event registration links ("Jiunge"): /jisajili/{event}
|--------------------------------------------------------------------------
*/

Route::get('/jisajili/{event:slug}', [JoinController::class, 'show'])->name('events.join');
Route::post('/jisajili/{event:slug}', [JoinController::class, 'store'])->middleware('throttle:event-registration')->name('events.join.store');
Route::post('/jisajili/{event:slug}/jiunge', [JoinController::class, 'storeForMember'])
    ->middleware(['auth:member', 'auth.session', 'throttle:event-registration'])
    ->name('events.join.member');
Route::redirect('/matukio/{event}/jisajili', '/jisajili/{event}', 301);

/*
|--------------------------------------------------------------------------
| Members (log in with phone number; "member" guard)
|--------------------------------------------------------------------------
*/

Route::middleware('guest:member')->group(function () {
    Route::get('/ingia', [SessionController::class, 'create'])->name('member.login');
    Route::post('/ingia', [SessionController::class, 'store'])->middleware('throttle:member-login')->name('member.login.store');
    Route::get('/fungua-akaunti', [SignupController::class, 'create'])->name('member.signup');
    Route::post('/fungua-akaunti', [SignupController::class, 'store'])->middleware('throttle:member-signup')->name('member.signup.store');
});

Route::middleware(['auth:member', 'auth.session'])->group(function () {
    Route::post('/toka', [SessionController::class, 'destroy'])->name('member.logout');
    Route::get('/akaunti/nenosiri', [PasswordController::class, 'edit'])->name('member.password.edit');
    Route::put('/akaunti/nenosiri', [PasswordController::class, 'update'])->middleware('throttle:member-login')->name('member.password.update');

    Route::get('/akaunti', AccountController::class)->name('member.dashboard');
    Route::get('/akaunti/wasifu', [ProfileController::class, 'edit'])->name('member.profile.edit');
    Route::put('/akaunti/wasifu', [ProfileController::class, 'update'])->name('member.profile.update');

    Route::get('/akaunti/matukio/{event:slug}', [MemberEventController::class, 'show'])->name('member.events.show');
    Route::put('/akaunti/matukio/{event:slug}', [MemberEventController::class, 'update'])->name('member.events.update');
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

        Route::get('/matukio/jipya', [EventController::class, 'create'])->name('events.create');
        Route::post('/matukio', [EventController::class, 'store'])->name('events.store');

        Route::prefix('/matukio/{event:slug}')->name('events.')->group(function () {
            Route::get('/', [EventController::class, 'show'])->name('show');
            Route::get('/mipangilio', [EventController::class, 'edit'])->name('edit');
            Route::put('/mipangilio', [EventController::class, 'update'])->name('update');

            Route::get('/washiriki', [EventParticipantController::class, 'index'])->name('participants.index');
            Route::get('/washiriki/ongeza', [EventParticipantController::class, 'create'])->name('participants.create');
            Route::post('/washiriki', [EventParticipantController::class, 'store'])->name('participants.store');
            Route::get('/washiriki/pakia', [ParticipantImportController::class, 'create'])->name('participants.import');
            Route::post('/washiriki/pakia', [ParticipantImportController::class, 'store'])->name('participants.import.store');

            Route::get('/matumizi', [ExpenseController::class, 'index'])->name('expenses.index');
            Route::post('/matumizi', [ExpenseController::class, 'store'])->name('expenses.store');

            Route::get('/ripoti', ReportController::class)->name('reports');
            Route::get('/ripoti/excel', [ExportController::class, 'excel'])->name('exports.excel');
            Route::get('/ripoti/csv', [ExportController::class, 'csv'])->name('exports.csv');
            Route::get('/ripoti/pdf', [ExportController::class, 'pdf'])->name('exports.pdf');
            Route::get('/ripoti/malipo', [ExportController::class, 'payments'])->name('exports.payments');
        });

        Route::post('/expenses/{expense}/reverse', [ExpenseController::class, 'reverse'])->name('expenses.reverse');

        Route::get('/maombi', [ApplicationController::class, 'index'])->name('applications.index');
        Route::post('/maombi/{participant}/idhinisha', [ApplicationController::class, 'approve'])->name('applications.approve');
        Route::post('/maombi/{participant}/kataa', [ApplicationController::class, 'reject'])->name('applications.reject');

        Route::get('/participants/{participant}', [ParticipantController::class, 'show'])->name('participants.show');
        Route::get('/participants/{participant}/edit', [ParticipantController::class, 'edit'])->name('participants.edit');
        Route::put('/participants/{participant}', [ParticipantController::class, 'update'])->name('participants.update');
        Route::get('/participants/{participant}/document', [ParticipantController::class, 'document'])->name('participants.document');

        Route::get('/participants/{participant}/payments', [PaymentController::class, 'index'])->name('participants.payments.index');
        Route::post('/participants/{participant}/payments', [PaymentController::class, 'store'])->name('participants.payments.store');
        Route::post('/payments/{payment}/reverse', [PaymentController::class, 'reverse'])->name('payments.reverse');
        Route::post('/payments/{payment}/correct', [PaymentController::class, 'correct'])->name('payments.correct');

        Route::get('/wanachama', [MemberController::class, 'index'])->name('members.index');
        Route::get('/wanachama/{member}', [MemberController::class, 'show'])->name('members.show');
        Route::put('/wanachama/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::post('/wanachama/{member}/reset-password', [MemberController::class, 'resetPassword'])->name('members.reset-password');
        Route::post('/wanachama/{member}/thibitisha', [MemberController::class, 'verify'])->name('members.verify');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::get('/admins', [AdminUserController::class, 'index'])->name('admins.index');
        Route::post('/admins', [AdminUserController::class, 'store'])->name('admins.store');
        Route::put('/admins/{admin}', [AdminUserController::class, 'update'])->name('admins.update');

        Route::get('/activity', ActivityLogController::class)->name('activity.index');
    });
});
