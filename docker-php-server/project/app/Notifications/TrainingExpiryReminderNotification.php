<?php

namespace App\Notifications;

use App\Models\Training\TrainingEnrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TrainingExpiryReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected TrainingEnrollment $enrollment
    ) {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'training_expiry_reminder',
            'training_enrollment_id' => $this->enrollment->id,
            'training_course_id' => $this->enrollment->training_course_id,
            'expires_at' => $this->enrollment->expires_at?->toIso8601String(),
            'message' => __('Your training will expire soon.'),
        ];
    }
}
