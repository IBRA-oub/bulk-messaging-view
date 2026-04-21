<?php

namespace Cloudfret\CfNotificationPush\Tests\Unit;

use Cloudfret\CfNotificationPush\Services\ExpoClient;
use Cloudfret\CfNotificationPush\Tests\TestCase;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Client;
use Psr\Log\NullLogger;

class ExpoClientTest extends TestCase
{
    public function test_send_returns_success_when_api_response_is_ok(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode(['data' => [['id' => 'ticket']]])),
        ]);

        $handler = HandlerStack::create($mock);
        $client = new Client(['handler' => $handler]);

        $service = new ExpoClient(
            endpoint: 'https://exp.host/--/api/v2/push/send',
            accessToken: 'token',
            timeout: 5,
            logger: new NullLogger()
        );

        // Override the internal Guzzle client for testing.
        $reflection = new \ReflectionClass($service);
        $property = $reflection->getProperty('client');
        $property->setAccessible(true);
        $property->setValue($service, $client);

        $result = $service->send([
            new \Cloudfret\CfNotificationPush\DTO\PushMessage('ExponentPushToken[abc]', 'Title', 'Body', ['foo' => 'bar']),
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame(200, $result['status']);
        $this->assertArrayHasKey('body', $result);
    }
}
