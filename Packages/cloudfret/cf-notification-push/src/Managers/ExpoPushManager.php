<?php

namespace Cloudfret\CfNotificationPush\Managers;

use Cloudfret\CfNotificationPush\Contracts\ExpoClientInterface;
use Cloudfret\CfNotificationPush\DTO\PushMessage;
use Cloudfret\CfNotificationPush\Jobs\SendPushJob;

class ExpoPushManager
{
    public function __construct(
        protected ExpoClientInterface $client,
        protected int $chunkSize = 100,
        protected bool $queueEnabled = true,
        protected string $queueName = 'default'
    ) {
    }

    /**
     * Send a list of Expo push tokens.
     *
     * @param array<string> $tokens
     * @param array<string, mixed> $data
     */
    public function send(array $tokens, string $title, string $body, array $data = [], ?bool $queue = null): array
    {
        $messages = $this->createMessages($tokens, $title, $body, $data);
        $chunks = array_chunk($messages, $this->chunkSize);

        $results = [];
        $useQueue = $queue ?? $this->queueEnabled;

        foreach ($chunks as $chunk) {
            if ($useQueue) {
                SendPushJob::dispatch($this->serializeMessages($chunk))->onQueue($this->queueName);
                $results[] = [
                    'queued' => true,
                    'count' => count($chunk),
                ];
                continue;
            }

            $results[] = $this->client->send($chunk);
        }

        return [
            'success' => true,
            'chunks' => count($chunks),
            'queued' => $useQueue,
            'results' => $results,
        ];
    }

    /**
     * Build PushMessage data objects.
     *
     * @param array<string> $tokens
     * @param array<string, mixed> $data
     * @return PushMessage[]
     */
    protected function createMessages(array $tokens, string $title, string $body, array $data = []): array
    {
        return array_map(function (string $token) use ($title, $body, $data): PushMessage {
            return new PushMessage($token, $title, $body, $data);
        }, array_values($tokens));
    }

    /**
     * Convert DTOs to a serializable structure for queued jobs.
     *
     * @param PushMessage[] $messages
     * @return array<int, array<string, mixed>>
     */
    protected function serializeMessages(array $messages): array
    {
        return array_map(function (PushMessage $message): array {
            return [
                'token' => $message->token,
                'title' => $message->title,
                'body' => $message->body,
                'data' => $message->data,
            ];
        }, $messages);
    }
}
