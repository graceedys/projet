<?php

namespace App\Notifications;

use App\Models\CourtCase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkflowStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(protected CourtCase $courtCase, protected string $action, protected ?string $comment = null)
    {
    }

    public function via(object $notifiable): array
    {
        $channels = [];
        if (config('court_workflow.notify_database', true)) $channels[] = 'database';
        if (config('court_workflow.notify_email', true) && !empty($notifiable->email)) $channels[] = 'mail';
        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Mise à jour workflow dossier ' . $this->courtCase->case_number)
            ->greeting('Bonjour,')
            ->line('Le dossier ' . $this->courtCase->case_number . ' a évolué dans le workflow.')
            ->line('Action : ' . $this->action)
            ->line('Nouveau statut : ' . $this->courtCase->status_label)
            ->when($this->comment, fn ($mail) => $mail->line('Commentaire : ' . $this->comment))
            ->action('Ouvrir le dossier', route('court-cases.show', $this->courtCase));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'court_case_id' => $this->courtCase->id,
            'case_number' => $this->courtCase->case_number,
            'action' => $this->action,
            'status' => $this->courtCase->status_label,
            'comment' => $this->comment,
        ];
    }
}
