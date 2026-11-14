<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Member;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Settings;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Relation::enforceMorphMap([
            'admin' => Admin::class,
            'event' => Event::class,
            'expense' => Expense::class,
            'member' => Member::class,
            'participant' => Participant::class,
            'payment' => Payment::class,
            'setting' => Setting::class,
        ]);

        Carbon::setLocale('sw');
        CarbonImmutable::setLocale('sw');

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        Gate::define('manage-settings', fn (Admin $admin) => $admin->is_active && $admin->isSuperAdmin());
        Gate::define('view-activity-logs', fn (Admin $admin) => $admin->is_active);

        $this->configureRateLimiting();

        View::composer('*', function ($view) {
            try {
                $appName = app(Settings::class)->appName();
            } catch (\Throwable) {
                $appName = 'UWAKA SAFARI MOROGORO';
            }

            $view->with('appName', $appName);
        });
    }

    private function configureRateLimiting(): void
    {
        // Phone numbers are widely known and many accounts use the shared
        // default password, so guessing is limited per phone across all IPs too.
        RateLimiter::for('member-login', function (Request $request) {
            $phone = preg_replace('/\D/', '', $request->string('phone_number')->toString());

            return [
                Limit::perMinute(5)->by('member-login:'.$phone.'|'.$request->ip()),
                Limit::perHour(20)->by('member-login-phone:'.$phone),
                Limit::perMinute(20)->by('member-login-ip:'.$request->ip()),
                Limit::perHour(60)->by('member-login-hourly:'.$request->ip()),
            ];
        });

        RateLimiter::for('member-signup', fn (Request $request) => Limit::perHour(10)->by('member-signup:'.$request->ip()));

        // Generous enough for a parish group registering on one Wi-Fi network.
        RateLimiter::for('event-registration', fn (Request $request) => [
            Limit::perMinute(10)->by('event-registration:'.$request->ip()),
            Limit::perHour(60)->by('event-registration-hourly:'.$request->ip()),
        ]);

        RateLimiter::for('admin-login', fn (Request $request) => [
            Limit::perMinute(5)->by('admin-login:'.Str::transliterate(Str::lower($request->string('email')->toString())).'|'.$request->ip()),
            Limit::perMinute(20)->by('admin-login-ip:'.$request->ip()),
        ]);
    }
}
