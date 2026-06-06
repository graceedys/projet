<?php

namespace App\Notifications;

use App\Models\CourtCase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CaseSentToProsecutionNotification extends Notification
{
    use Queueable;

    public function __construct(public CourtCase $courtCase)
    {
    }

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Dossier transmis au parquet')
            ->line('Le dossier vous a été transmis pour avis.')
            ->line('N° dossier : ' . $this->courtCase->case_number);
    }

    public function toArray($notifiable): array
    {
        return [
            'court_case_id' => $this->courtCase->id,
            'type' => 'case_sent_to_prosecution',
        ];
    }
}