<?php

namespace App\Notifications;

use App\Models\DocumentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Sent to the (active) client account linked to a resident when their document
 * request changes status. Payload matches the shape the header dropdown and
 * notifications page already render: title, message, url.
 */
class DocumentRequestStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $event,
        private readonly DocumentRequest $document,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $number = $this->document->control_number;

        [$title, $message] = match ($this->event) {
            'approved' => [
                'Request approved',
                "Your request {$number} has been approved. You will be notified once the document is ready for release.",
            ],
            'released' => [
                'Document ready for release',
                "Your request {$number} has been released and is ready for pickup.",
            ],
            'cancelled' => [
                'Request cancelled',
                "Your request {$number} was cancelled. Please visit the barangay hall or contact staff for details.",
            ],
            default => [
                'Request updated',
                "Your request {$number} has been updated.",
            ],
        };

        return [
            'category' => 'document_status',
            'event' => $this->event,
            'recordType' => 'document_request',
            'recordId' => $this->document->id,
            'title' => $title,
            'message' => $message,
            'url' => route('portal.requests.show', $this->document),
        ];
    }
}
