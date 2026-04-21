<?php

namespace Cloudfret\CfNotificationPush\DTO;

class PushMessage
{
    public function __construct(
        public string $token,
        public string $title,
        public string $body,
        public array $data = []
    ) {
    }

    /**
     * Convert the DTO to the Expo notification payload.
     */
    public function toPayload(): array
    {
        return [
            'to' => $this->token,
            'title' => $this->title,
            'body' => $this->body,
            'data' => $this->data,
            'sound' => 'default',
            'priority' => 'high',
        ];
    }
}
