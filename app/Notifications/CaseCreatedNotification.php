<?php

namespace App\Notifications;

use App\Models\CourtCase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CaseCreatedNotification extends Notification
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
            ->subject('Nouveau dossier enregistré')
            ->line('Un nouveau dossier a été créé.')
            ->line('N° dossier : ' . $this->courtCase->case_number)
            ->line('Objet : ' . $this->courtCase->subject);
    }

    public function toArray($notifiable): array
    {
        return [
            'court_case_id' => $this->courtCase->id,
            'case_number' => $this->courtCase->case_number,
            'subject' => $this->courtCase->subject,
            'type' => 'case_created',
        ];
    }
}