<?php

namespace App\Notifications;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DocumentWorkflowNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Document $document,
        public readonly string $message,
        public readonly string $url,
        public readonly string $actionType,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'document_id'    => $this->document->id,
            'document_title' => $this->document->title,
            'message'        => $this->message,
            'url'            => $this->url,
            'action_type'    => $this->actionType,
        ];
    }
}
