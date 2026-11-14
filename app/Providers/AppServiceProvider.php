<?php

namespace App\Providers;

use App\Models\Admin;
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
        RateLimiter::for('participant-access', fn (Request $request) => [
            Limit::perMinute(5)->by('participant-access:'.$request->ip()),
            Limit::perHour(30)->by('participant-access-hourly:'.$request->ip()),
        ]);

        RateLimiter::for('participant-edit', fn (Request $request) => Limit::perMinute(20)->by('participant-edit:'.$request->ip()));

        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute(10)->by('registration:'.$request->ip()));

        RateLimiter::for('admin-login', fn (Request $request) => [
            Limit::perMinute(5)->by('admin-login:'.Str::transliterate(Str::lower($request->string('email')->toString())).'|'.$request->ip()),
            Limit::perMinute(20)->by('admin-login-ip:'.$request->ip()),
        ]);
    }
}
