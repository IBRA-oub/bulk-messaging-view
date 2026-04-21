<?php

namespace Cloudfret\CfNotificationPush;

use Illuminate\Support\ServiceProvider;
use Cloudfret\CfNotificationPush\Contracts\ExpoClientInterface;
use Cloudfret\CfNotificationPush\Managers\ExpoPushManager;
use Cloudfret\CfNotificationPush\Services\ExpoClient;

class ExpoPushServiceProvider extends ServiceProvider
{
    /**
     * Register package services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/expo-push.php', 'expo-push');

        $this->app->singleton(ExpoClientInterface::class, function ($app) {
            return new ExpoClient(
                config('expo-push.endpoint'),
                config('expo-push.access_token'),
                config('expo-push.timeout'),
                $app->make('log')
            );
        });

        $this->app->singleton(ExpoPushManager::class, function ($app) {
            return new ExpoPushManager(
                $app->make(ExpoClientInterface::class),
                config('expo-push.chunk_size', 100),
                config('expo-push.queue.enabled', true),
                config('expo-push.queue.name', 'default')
            );
        });

        $this->app->alias(ExpoPushManager::class, 'expo-push');
    }

    /**
     * Bootstrap package services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/expo-push.php' => config_path('expo-push.php'),
            ], 'expo-push-config');
        }
    }
}
