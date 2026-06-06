<?php

namespace App\Mail;

use App\Models\CourtCase;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WorkflowNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public CourtCase $courtCase,
        public string $step,
        public string $messageText
    ) {}

    public function build()
    {
        return $this
            ->subject("Cour Suprême - {$this->step}")
            ->view('emails.workflow');
    }
}