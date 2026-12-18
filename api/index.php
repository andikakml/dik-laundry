<?php

// Warm Laravel config & route caches once per Vercel serverless container into /tmp
// Subsequent warm requests skip parsing config/*.php and routes/*.php completely.
if ((isset($_ENV['VERCEL']) || getenv('VERCEL')) && ! is_file('/tmp/.laravel-warmed')) {
    $configCache = $_ENV['APP_CONFIG_CACHE'] ?? getenv('APP_CONFIG_CACHE') ?: '/tmp/config.php';
    $routesCache = $_ENV['APP_ROUTES_CACHE'] ?? getenv('APP_ROUTES_CACHE') ?: '/tmp/routes.php';

    if (! is_file($configCache) || ! is_file($routesCache)) {
        try {
            require_once __DIR__.'/../vendor/autoload.php';
            $bootstrapApp = require __DIR__.'/../bootstrap/app.php';
            $consoleKernel = $bootstrapApp->make(Illuminate\Contracts\Console\Kernel::class);

            if (! is_file($configCache)) {
                $consoleKernel->call('config:cache');
            }
            if (! is_file($routesCache)) {
                $consoleKernel->call('route:cache');
            }
        } catch (Throwable) {
            // Fall back gracefully to uncached bootstrap if anything fails
        }
    }

    @file_put_contents('/tmp/.laravel-warmed', '1');
}

// Forward Vercel serverless requests to Laravel's public entrypoint
require __DIR__.'/../public/index.php';
