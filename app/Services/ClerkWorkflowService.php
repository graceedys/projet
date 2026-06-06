<?php

namespace App\Services;

use App\Enums\CaseStatus;
use App\Models\CourtCase;
use App\Models\WorkflowTransition;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Mail;
use App\Mail\WorkflowNotificationMail;

use App\Models\AuditLog;

class ClerkWorkflowService
{
    public function reception(CourtCase $courtCase, array $data, $actor = null): CourtCase
    {
        $this->assertStep('reception', $courtCase->current_step);
        $this->assertRole($actor, ['registry', 'admin']);

        return DB::transaction(function () use ($courtCase, $data, $actor) {
            $courtCase->update([
                'received_at' => $data['received_at'] ?? now(),
                'status' => CaseStatus::RECEIVED->value,
            ]);

            $this->logTransition($courtCase, 'reception', $actor);
            $this->logAudit($courtCase, 'workflow_reception', $actor);

             //$courtCase->load('reportingJudge');
             logger('WORKFLOW EMAIL TRIGGERED');

            $this->sendWorkflowEmail(
                'graceedys@gmail.com',
                //$courtCase->reportingJudge?->email,
                $courtCase,
                'Instruction',
                'Un nouveau dossier judiciaire a été créé.'
            );

            return $courtCase->fresh();
        });
    }

    public function distribution(CourtCase $courtCase, array $data, $actor = null): CourtCase
    {
        $this->assertStep('distribution', $courtCase->current_step);
        $this->assertRole($actor, ['president', 'admin']);

        return DB::transaction(function () use ($courtCase, $data, $actor) {
            $courtCase->update([
                'chamber_id' => $data['chamber_id'] ?? $courtCase->chamber_id,
                'distribution_date' => $data['distribution_date'] ?? now(),
                'judgment_deadline_months' => $data['judgment_deadline_months'] ?? $courtCase->judgment_deadline_months,
                'target_judgment_date' => $data['target_judgment_date'] ?? $courtCase->target_judgment_date,
                'status' => CaseStatus::DISTRIBUTED->value,
            ]);

            $this->logTransition($courtCase, 'distribution', $actor);
            $this->logAudit($courtCase, 'workflow_distribution', $actor);

            //$courtCase->load('reportingJudge');
            logger('WORKFLOW EMAIL TRIGGERED');

            $this->sendWorkflowEmail(
                'graceedys@gmail.com',
                //$courtCase->reportingJudge?->email,
                $courtCase,
                'Instruction',
                'Un nouveau dossier judiciaire vous a été affecté.'
            );

            return $courtCase->fresh();
        });
    }

    public function instruction(CourtCase $courtCase, array $data, $actor = null): CourtCase
    {
        $this->assertStep('instruction', $courtCase->current_step);
        $this->assertRole($actor, ['registry', 'judge', 'admin']);

        return DB::transaction(function () use ($courtCase, $data, $actor) {
            $status = !empty($data['sent_to_prosecution_at'])
                ? CaseStatus::SENT_TO_PROSECUTION->value
                : CaseStatus::REPORTING_JUDGE_ASSIGNED->value;

            $courtCase->update([
                'reporting_judge_user_id' => $data['reporting_judge_user_id'] ?? $courtCase->reporting_judge_user_id,
                'reporting_judge_assigned_at' => $data['reporting_judge_assigned_at'] ?? now(),
                'request_notified_at' => $data['request_notified_at'] ?? $courtCase->request_notified_at,
                'response_memo_received_at' => $data['response_memo_received_at'] ?? $courtCase->response_memo_received_at,
                'response_memo_notified_at' => $data['response_memo_notified_at'] ?? $courtCase->response_memo_notified_at,
                'report_finalized_at' => $data['report_finalized_at'] ?? $courtCase->report_finalized_at,
                'draft_decision_finalized_at' => $data['draft_decision_finalized_at'] ?? $courtCase->draft_decision_finalized_at,
                'sent_to_prosecution_at' => $data['sent_to_prosecution_at'] ?? $courtCase->sent_to_prosecution_at,
                'status' => $status,
            ]);

            $this->logTransition($courtCase, 'instruction', $actor);
            $this->logAudit($courtCase, 'workflow_instruction', $actor);

           // $courtCase->load('prosecutor');
           logger('WORKFLOW EMAIL TRIGGERED');

            $this->sendWorkflowEmail(
                'graceedys@gmail.com',
                //$courtCase->prosecutor?->email,
                $courtCase,
                'Parquet',
                'Un dossier est transmis pour avis du parquet.'
            );

            return $courtCase->fresh();
        });
    }

    public function prosecution(CourtCase $courtCase, array $data, $actor = null): CourtCase
    {
        $this->assertStep('prosecution', $courtCase->current_step);
        $this->assertRole($actor, ['prosecution', 'admin']);

        return DB::transaction(function () use ($courtCase, $data, $actor) {
            $opinionFinalizedAt = $data['prosecution_opinion_finalized_at']
                ?? $courtCase->prosecution_opinion_finalized_at
                ?? now();

            $courtCase->update([
                'prosecutor_user_id' => $data['prosecutor_user_id'] ?? $courtCase->prosecutor_user_id,
                'prosecutor_assigned_at' => $data['prosecutor_assigned_at'] ?? $courtCase->prosecutor_assigned_at ?? now(),
                'prosecution_opinion_finalized_at' => $opinionFinalizedAt,
                'returned_to_registry_at' => $data['returned_to_registry_at'] ?? $courtCase->returned_to_registry_at ?? now(),
                'status' => CaseStatus::HEARING_SCHEDULED->value,
            ]);

            $this->logTransition($courtCase, 'prosecution', $actor);
            $this->logAudit($courtCase, 'workflow_prosecution', $actor);
            logger('WORKFLOW EMAIL TRIGGERED');

            $this->sendWorkflowEmail(
                'graceedys@gmail.com',
                $courtCase,
                'Jugement',
                'Le dossier est prêt pour mise en délibéré.'
            );

            return $courtCase->fresh();
        });
    }

    public function judgment(CourtCase $courtCase, array $data, $actor = null): CourtCase
    {
        $this->assertStep('judgment', $courtCase->current_step);
        $this->assertRole($actor, ['judge', 'president', 'registry', 'admin']);

        return DB::transaction(function () use ($courtCase, $data, $actor) {
            $status = CaseStatus::HEARING_SCHEDULED->value;

            if (!empty($data['decision_rendered_at'])) {
                $status = CaseStatus::DECISION_RENDERED->value;
            }

            if (!empty($data['decision_signed_at'])) {
                $status = CaseStatus::DECISION_SIGNING->value;
            }

            if (!empty($data['closed_at'])) {
                $status = CaseStatus::CLOSED->value;
            }

            $courtCase->update([
                'hearing_date' => $data['hearing_date'] ?? $courtCase->hearing_date,
                'deliberation_date' => $data['deliberation_date'] ?? $courtCase->deliberation_date,
                'decision_rendered_at' => $data['decision_rendered_at'] ?? $courtCase->decision_rendered_at,
                'decision_registry_number' => $data['decision_registry_number'] ?? $courtCase->decision_registry_number,
                'decision_summary' => $data['decision_summary'] ?? $courtCase->decision_summary,
                'decision_signed_at' => $data['decision_signed_at'] ?? $courtCase->decision_signed_at,
                'closed_at' => $data['closed_at'] ?? $courtCase->closed_at,
                'status' => $status,
            ]);

            $this->logTransition($courtCase, 'judgment', $actor);
            $this->logAudit($courtCase, 'workflow_judgment', $actor);

            if ($status === CaseStatus::CLOSED->value) {
                logger('WORKFLOW EMAIL TRIGGERED');
                $this->sendWorkflowEmail(
                    'graceedys@gmail.com',
                    $courtCase,
                    'Dossier clôturé',
                    'Le dossier judiciaire a été clôturé.'
                );
            }

            return $courtCase->fresh();
        });
    }

    protected function logTransition(CourtCase $courtCase, string $step, $actor = null): void
    {
        WorkflowTransition::create([
            'court_case_id' => $courtCase->id,
            'action' => $step,
            'from_status' => null,
            'to_status' => $step,
            'performed_by' => $actor->id ?? null,
            'metadata' => json_encode([]),
            'changed_at' => now(),
        ]);
    }

    protected function assertStep(string $expected, string $actual): void
    {
        if ($expected !== $actual) {
            abort(422, "Action impossible. Étape actuelle : {$actual}");
        }
    }

   protected function assertRole($user, array $allowed): void
    {
        $role = null;

        if ($user && isset($user->role_code)) {
            $role = $user->role_code;
        }

        if (!$role && $user && isset($user->role)) {
            $role = is_string($user->role)
                ? $user->role
                : ($user->role->code ?? null);
        }

        if (!in_array($role, $allowed, true)) {
            abort(403, 'Action non autorisée pour le rôle : ' . ($role ?? 'aucun'));
        }
    }

    protected function sendWorkflowEmail(
        ?string $email,
        CourtCase $courtCase,
        string $step,
        string $message
    ): void {
        if (!$email) {
            return;
        }

        try {
            Mail::to($email)->send(
                new WorkflowNotificationMail(
                    $courtCase,
                    $step,
                    $message
                )
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }


     protected function logAudit(
        CourtCase $courtCase,
        string $eventType,
        $actor = null
    ): void {
        AuditLog::create([
            'court_case_id' => $courtCase->id,
            'user_id' => $actor->id ?? null,
            'event_type' => $eventType,
            'entity_type' => 'court_case',
            'entity_id' => $courtCase->id,
            'old_values' => json_encode([]),
            'new_values' => json_encode([
                'status' => $courtCase->status,
                'step' => $courtCase->current_step,
            ]),
            'created_at' => now(),
        ]);
    }

}