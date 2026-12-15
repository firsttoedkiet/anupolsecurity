<?php

namespace App\Contracts\Training;

interface TrainingPushNotificationSender
{
    /**
     * @param array<string, mixed> $payload
     */
    public function send(int $userId, string $title, string $body, array $payload = []): void;
}
