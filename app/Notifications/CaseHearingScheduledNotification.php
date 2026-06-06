<?php

namespace App\Notifications;

use App\Models\CourtCase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CaseHearingScheduledNotification extends Notification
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
            ->subject('Audience programmée')
            ->line('Une audience a été programmée pour le dossier.')
            ->line('N° dossier : ' . $this->courtCase->case_number)
            ->line('Date : ' . optional($this->courtCase->hearing_date)->format('d/m/Y H:i'));
    }

    public function toArray($notifiable): array
    {
        return [
            'court_case_id' => $this->courtCase->id,
            'type' => 'case_hearing_scheduled',
        ];
    }
}