<?php

namespace Cloudfret\CfNotificationPush\Tests\Unit;

use Cloudfret\CfNotificationPush\Contracts\ExpoClientInterface;
use Cloudfret\CfNotificationPush\Managers\ExpoPushManager;
use Cloudfret\CfNotificationPush\Tests\TestCase;

class ExpoPushManagerTest extends TestCase
{
    public function test_send_sends_messages_in_chunks_when_queue_disabled(): void
    {
        $client = $this->createMock(ExpoClientInterface::class);
        $client
            ->expects($this->exactly(2))
            ->method('send')
            ->willReturn(['success' => true]);

        $manager = new ExpoPushManager($client, chunkSize: 3, queueEnabled: false);

        $result = $manager->send(
            ['ExponentPushToken[one]', 'ExponentPushToken[two]', 'ExponentPushToken[three]', 'ExponentPushToken[four]'],
            'Title',
            'Body',
            ['foo' => 'bar'],
            queue: false
        );

        $this->assertTrue($result['success']);
        $this->assertSame(2, $result['chunks']);
        $this->assertFalse($result['queued']);
        $this->assertCount(2, $result['results']);
    }
}
