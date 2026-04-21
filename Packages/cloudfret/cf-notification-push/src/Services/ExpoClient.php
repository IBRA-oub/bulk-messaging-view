<?php

namespace Cloudfret\CfNotificationPush\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;
use Cloudfret\CfNotificationPush\Contracts\ExpoClientInterface;
use Cloudfret\CfNotificationPush\DTO\PushMessage;

class ExpoClient implements ExpoClientInterface
{
    protected Client $client;
    protected string $endpoint;
    protected string $accessToken;
    protected int $timeout;
    protected LoggerInterface $logger;

    public function __construct(
        string $endpoint,
        string $accessToken,
        int $timeout,
        LoggerInterface $logger
    ) {
        $this->endpoint = $endpoint;
        $this->accessToken = $accessToken;
        $this->timeout = $timeout;
        $this->logger = $logger;
        $this->client = new Client();
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    /**
     * @param PushMessage[] $messages
     */
    public function send(array $messages): array
    {
        $payload = array_map(static fn (PushMessage $message): array => $message->toPayload(), $messages);

        try {
            $response = $this->client->post($this->endpoint, [
                'headers' => $this->getHeaders(),
                'json' => $payload,
                'timeout' => $this->timeout,
            ]);

            $body = (string) $response->getBody();
            $data = json_decode($body, true);

            return [
                'success' => true,
                'status' => $response->getStatusCode(),
                'body' => $data,
            ];
        } catch (GuzzleException $exception) {
            $this->logger->error('Expo Push API request failed', [
                'message' => $exception->getMessage(),
                'endpoint' => $this->endpoint,
            ]);

            return [
                'success' => false,
                'error' => $exception->getMessage(),
            ];
        }
    }

    protected function getHeaders(): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        if (!empty($this->accessToken)) {
            $headers['Authorization'] = 'Bearer ' . $this->accessToken;
        }

        return $headers;
    }
}
