<?php

namespace App\Services\Workflow;

use App\Mail\CaseWorkflowNotificationMail;
use App\Models\CourtCase;
use App\Models\User;
use App\Models\WorkflowNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class CaseNotificationService
{
    public function notifyUsers(CourtCase $courtCase, Collection $users, string $type, string $title, string $message): void
    {
        $users->filter(fn ($user) => $user instanceof User)->unique('id')->each(function (User $user) use ($courtCase, $type, $title, $message) {
            WorkflowNotification::create([
                'court_case_id' => $courtCase->id,
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'payload' => [
                    'case_number' => $courtCase->case_number,
                    'status' => $courtCase->status?->value ?? $courtCase->status,
                ],
                'sent_at' => now(),
            ]);

            if (!empty($user->email)) {
                Mail::to($user->email)->send(new CaseWorkflowNotificationMail($courtCase, $title, $message));
            }
        });
    }
}
