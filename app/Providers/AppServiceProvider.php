<?php

namespace App\Providers;

use App\Contracts\OtpGateway;
use App\Services\LogOtpGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('otp', function (Request $request): Limit {
            $phone = (string) $request->input('phone', '');

            return Limit::perMinute(3)->by($phone . '|' . $request->ip());
        });

        RateLimiter::for('auth', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
    public function register(): void
    {
        $this->app->bind(OtpGateway::class, LogOtpGateway::class);
    }
}
