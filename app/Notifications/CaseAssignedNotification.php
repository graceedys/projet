<?php

namespace App\Notifications;

use App\Models\CourtCase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CaseAssignedNotification extends Notification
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
            ->subject('Dossier affecté')
            ->line('Un dossier vous a été affecté comme juge rapporteur.')
            ->line('N° dossier : ' . $this->courtCase->case_number);
    }

    public function toArray($notifiable): array
    {
        return [
            'court_case_id' => $this->courtCase->id,
            'type' => 'case_assigned',
        ];
    }
}