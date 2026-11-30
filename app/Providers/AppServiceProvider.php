<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Catch N+1 lazy-loading, silent attribute discard, and missing attribute bugs during dev & test
        Model::shouldBeStrict(! $this->app->isProduction());

        if (config('wedding.scheme') === 'https') {
            URL::forceScheme('https');
        }

        $this->configureRateLimiters();
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('admin-login', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(5)
                ->by($email.'|'.$request->ip())
                ->response(function () {
                    return back()
                        ->withErrors(['email' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam 1 menit.'])
                        ->withStatus(429);
                });
        });

        RateLimiter::for('rsvp-submit', function (Request $request): Limit {
            $slug = (string) $request->route('slug', 'unknown');

            return Limit::perMinute(5)
                ->by($slug.'|'.$request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'Terlalu banyak pengiriman dalam waktu singkat. Silakan tunggu sebentar.',
                    ], 429);
                });
        });

        RateLimiter::for('rsvp-read', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) $request->ip());
        });
    }
}
