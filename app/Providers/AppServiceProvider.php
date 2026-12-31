<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $locale = config('app.locale', 'id');

        App::setLocale($locale);
        Carbon::setLocale($locale);

        setlocale(LC_TIME, 'id_ID.UTF-8', 'id_ID.utf8', 'id_ID', 'Indonesian');

        $this->configureLoginRateLimiter();
    }

    /**
     * Batas ketat dihitung per email dan alamat IP agar petugas dalam satu
     * jaringan tidak saling memblokir; batas per IP menahan tebakan massal.
     */
    private function configureLoginRateLimiter(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $accountKey = Str::transliterate(Str::lower(is_string($email) ? $email : '')).'|'.$request->ip();

            $tooManyAttempts = fn (Request $request, array $headers): RedirectResponse => redirect()
                ->route('login')
                ->withErrors(['email' => __('auth.throttle', ['seconds' => $headers['Retry-After']])])
                ->withInput($request->only('email'));

            return [
                Limit::perMinute(5)->by($accountKey)->response($tooManyAttempts),
                Limit::perMinute(30)->by($request->ip())->response($tooManyAttempts),
            ];
        });
    }
}
