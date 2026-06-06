<?php

namespace App\Services\Workflow;

use App\Enums\CaseStatus;
use App\Models\CourtCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CaseWorkflowService
{
    public function __construct(
        private readonly CaseTransitionValidator $validator,
        private readonly CaseNotificationService $notificationService,
        private readonly NextcloudWorkflowHookService $nextcloudWorkflowHookService,
    ) {}

    public function updateReception(CourtCase $courtCase, array $data, ?int $userId = null): CourtCase
    {
        $courtCase->fill([
            'received_at' => Arr::get($data, 'received_at', $courtCase->received_at),
            'subject' => Arr::get($data, 'subject', $courtCase->subject),
            'legal_matter_id' => Arr::get($data, 'legal_matter_id', $courtCase->legal_matter_id),
            'challenged_decision_summary' => Arr::get($data, 'challenged_decision_summary', $courtCase->challenged_decision_summary),
        ]);
        $courtCase->updated_by = $userId;
        $courtCase->save();
        return $courtCase->refresh();
    }

    public function updateDistribution(CourtCase $courtCase, array $data, ?int $userId = null): CourtCase
    {
        $courtCase->fill([
            'chamber_id' => Arr::get($data, 'chamber_id', $courtCase->chamber_id),
            'distribution_date' => Arr::get($data, 'distribution_date', $courtCase->distribution_date),
            'judgment_deadline_months' => Arr::get($data, 'judgment_deadline_months', $courtCase->judgment_deadline_months),
            'target_judgment_date' => Arr::get($data, 'target_judgment_date', $courtCase->target_judgment_date),
        ]);
        $courtCase->updated_by = $userId;
        $courtCase->save();
        return $courtCase->refresh();
    }

    public function updateInstruction(CourtCase $courtCase, array $data, ?int $userId = null): CourtCase
    {
        $courtCase->fill([
            'reporting_judge_user_id' => Arr::get($data, 'reporting_judge_user_id', $courtCase->reporting_judge_user_id),
            'reporting_judge_assigned_at' => Arr::get($data, 'reporting_judge_assigned_at', $courtCase->reporting_judge_assigned_at),
            'request_notified_at' => Arr::get($data, 'request_notified_at', $courtCase->request_notified_at),
            'response_memo_received_at' => Arr::get($data, 'response_memo_received_at', $courtCase->response_memo_received_at),
            'response_memo_notified_at' => Arr::get($data, 'response_memo_notified_at', $courtCase->response_memo_notified_at),
            'report_completed' => Arr::get($data, 'report_completed', $courtCase->report_completed),
            'report_finalized_at' => Arr::get($data, 'report_finalized_at', $courtCase->report_finalized_at),
            'draft_decision_completed' => Arr::get($data, 'draft_decision_completed', $courtCase->draft_decision_completed),
            'draft_decision_finalized_at' => Arr::get($data, 'draft_decision_finalized_at', $courtCase->draft_decision_finalized_at),
            'sent_to_prosecution_at' => Arr::get($data, 'sent_to_prosecution_at', $courtCase->sent_to_prosecution_at),
        ]);
        $courtCase->updated_by = $userId;
        $courtCase->save();
        return $courtCase->refresh();
    }

    public function updateProsecution(CourtCase $courtCase, array $data, ?int $userId = null): CourtCase
    {
        $courtCase->fill([
            'prosecutor_user_id' => Arr::get($data, 'prosecutor_user_id', $courtCase->prosecutor_user_id),
            'prosecutor_assigned_at' => Arr::get($data, 'prosecutor_assigned_at', $courtCase->prosecutor_assigned_at),
            'prosecution_opinion_completed' => Arr::get($data, 'prosecution_opinion_completed', $courtCase->prosecution_opinion_completed),
            'prosecution_opinion_finalized_at' => Arr::get($data, 'prosecution_opinion_finalized_at', $courtCase->prosecution_opinion_finalized_at),
            'returned_to_registry_at' => Arr::get($data, 'returned_to_registry_at', $courtCase->returned_to_registry_at),
        ]);
        $courtCase->updated_by = $userId;
        $courtCase->save();
        return $courtCase->refresh();
    }

    public function updateJudgment(CourtCase $courtCase, array $data, ?int $userId = null): CourtCase
    {
        $courtCase->fill([
            'hearing_date' => Arr::get($data, 'hearing_date', $courtCase->hearing_date),
            'deliberation_date' => Arr::get($data, 'deliberation_date', $courtCase->deliberation_date),
            'decision_rendered_flag' => Arr::get($data, 'decision_rendered_flag', $courtCase->decision_rendered_flag),
            'decision_registry_number' => Arr::get($data, 'decision_registry_number', $courtCase->decision_registry_number),
            'decision_rendered_at' => Arr::get($data, 'decision_rendered_at', $courtCase->decision_rendered_at),
            'decision_summary' => Arr::get($data, 'decision_summary', $courtCase->decision_summary),
            'decision_signed_flag' => Arr::get($data, 'decision_signed_flag', $courtCase->decision_signed_flag),
            'decision_signed_at' => Arr::get($data, 'decision_signed_at', $courtCase->decision_signed_at),
            'closed_at' => Arr::get($data, 'closed_at', $courtCase->closed_at),
        ]);
        $courtCase->updated_by = $userId;
        $courtCase->save();
        return $courtCase->refresh();
    }

    public function transition(CourtCase $courtCase, ?CaseStatus $targetStatus, ?int $userId = null, ?string $comment = null): CourtCase
    {
        return DB::transaction(function () use ($courtCase, $targetStatus, $userId, $comment) {
            $currentStatus = $courtCase->status instanceof CaseStatus
                ? $courtCase->status
                : CaseStatus::fromLabelOrValue(is_string($courtCase->status) ? $courtCase->status : null);

            if (!$currentStatus) {
                throw new \RuntimeException('Statut courant invalide.');
            }

            $targetStatus = $targetStatus ?: $currentStatus->next();

            if (!$targetStatus) {
                throw new \RuntimeException('Aucune étape suivante disponible.');
            }

            $this->validator->validateForStatus($courtCase, $targetStatus);

            $courtCase->status = $targetStatus->value;
            if ($targetStatus === CaseStatus::CLOSED && empty($courtCase->closed_at)) {
                $courtCase->closed_at = now();
            }
            $courtCase->updated_by = $userId;
            $courtCase->save();

            $courtCase->workflowTransitions()->create([
                'from_status' => $currentStatus->value,
                'to_status' => $targetStatus->value,
                'changed_by' => $userId,
                'changed_at' => now(),
                'comment' => $comment,
            ]);

            $this->nextcloudWorkflowHookService->onCaseStatusChanged($courtCase->fresh());

            return $courtCase->refresh();
        });
    }
}
