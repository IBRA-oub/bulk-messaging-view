<?php

namespace Cloudfret\CfNotificationPush\Tests\Unit;

use Cloudfret\CfNotificationPush\DTO\PushMessage;
use Cloudfret\CfNotificationPush\Tests\TestCase;

class PushMessageTest extends TestCase
{
    public function test_it_can_convert_to_expo_payload(): void
    {
        $message = new PushMessage(
            'ExponentPushToken[abc123]',
            'Hello',
            'Test body',
            ['key' => 'value']
        );

        $payload = $message->toPayload();

        $this->assertSame('ExponentPushToken[abc123]', $payload['to']);
        $this->assertSame('Hello', $payload['title']);
        $this->assertSame('Test body', $payload['body']);
        $this->assertSame(['key' => 'value'], $payload['data']);
        $this->assertSame('default', $payload['sound']);
        $this->assertSame('high', $payload['priority']);
    }
}
