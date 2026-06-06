<?php

namespace App\Services\Workflow;

use App\Enums\CaseStatus;
use App\Models\CourtCase;

class CaseFormStateService
{
    public function for(CourtCase $courtCase): array
    {
        $status = $courtCase->status;
        if (!$status instanceof CaseStatus) {
            $status = CaseStatus::fromLabelOrValue(is_string($status) ? $status : null) ?? CaseStatus::RECEIVED;
        }

        $current = $status->value;

        return [
            'current_status' => $current,
            'current_status_label' => $status->label(),
            'steps' => [
                'reception' => ['editable' => $current === CaseStatus::RECEIVED->value],
                'distribution' => ['editable' => in_array($current, [CaseStatus::RECEIVED->value, CaseStatus::DISTRIBUTED->value], true)],
                'instruction' => ['editable' => in_array($current, [CaseStatus::REPORTING_JUDGE_ASSIGNED->value, CaseStatus::INSTRUCTION_IN_PROGRESS->value, CaseStatus::SENT_TO_PROSECUTION->value], true)],
                'prosecution' => ['editable' => in_array($current, [CaseStatus::PROSECUTION_OPINION_IN_PROGRESS->value, CaseStatus::PROSECUTION_OPINION_FINALIZED->value], true)],
                'judgment' => ['editable' => in_array($current, [CaseStatus::HEARING_SCHEDULED->value, CaseStatus::UNDER_DELIBERATION->value, CaseStatus::DECISION_RENDERED->value, CaseStatus::DECISION_SIGNING->value, CaseStatus::CLOSED->value], true)],
            ],
        ];
    }
}
