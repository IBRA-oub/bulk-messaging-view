<?php

namespace Cloudfret\CfNotificationPush\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Cloudfret\CfNotificationPush\Contracts\ExpoClientInterface;
use Cloudfret\CfNotificationPush\DTO\PushMessage;

class SendPushJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $messages;

    public function __construct(array $messages)
    {
        $this->messages = $messages;
    }

    public function handle(ExpoClientInterface $client): void
    {
        $payload = array_map(function (array $message): PushMessage {
            return new PushMessage(
                $message['token'],
                $message['title'],
                $message['body'],
                $message['data'] ?? []
            );
        }, $this->messages);

        $client->send($payload);
    }

    public function tries(): int
    {
        return 3;
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }
}
