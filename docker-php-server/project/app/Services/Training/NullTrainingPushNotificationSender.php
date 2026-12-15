<?php

namespace App\Services\Training;

use App\Contracts\Training\TrainingPushNotificationSender;
use Illuminate\Support\Facades\Log;

class NullTrainingPushNotificationSender implements TrainingPushNotificationSender
{
    public function send(int $userId, string $title, string $body, array $payload = []): void
    {
        Log::debug('Training push (stub)', compact('userId', 'title', 'body', 'payload'));
    }
}
