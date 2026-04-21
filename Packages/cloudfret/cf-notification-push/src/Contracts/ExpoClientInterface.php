<?php

namespace Cloudfret\CfNotificationPush\Contracts;

use Cloudfret\CfNotificationPush\DTO\PushMessage;

interface ExpoClientInterface
{
    /**
     * Send one or more prepared Expo messages.
     *
     * @param PushMessage[] $messages
     * @return array
     */
    public function send(array $messages): array;

    public function getEndpoint(): string;
}
