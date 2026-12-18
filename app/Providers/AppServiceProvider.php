<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use App\Http\Middleware\NoCache;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Register your middleware alias
        $router = $this->app->make(\Illuminate\Routing\Router::class);
        $router->aliasMiddleware('nocache', NoCache::class);
        app('router')->aliasMiddleware('nocache', NoCache::class);

        RateLimiter::for('ai-reply', function (Request $request) {
            $userId = optional($request->user())->id;
            $key = $userId ? 'user:' . $userId : 'ip:' . $request->ip();

            return [
                Limit::perMinute(12)->by($key),
            ];
        });
    }
}
