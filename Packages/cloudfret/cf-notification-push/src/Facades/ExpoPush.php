<?php

namespace Cloudfret\CfNotificationPush\Facades;

use Illuminate\Support\Facades\Facade;

class ExpoPush extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'expo-push';
    }
}
