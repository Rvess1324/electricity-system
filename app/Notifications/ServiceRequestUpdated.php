<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * An in-app notice about a service request (shown in the bell). Not sent by email.
 */
class ServiceRequestUpdated extends Notification
{
    public function __construct(
        public string $message,
        public string $url,
        public string $status,
        public int $requestId,
    ) {
        //
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'url' => $this->url,
            'status' => $this->status,
            'request_id' => $this->requestId,
        ];
    }
}
