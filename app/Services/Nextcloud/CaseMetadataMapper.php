<?php

namespace App\Services\Nextcloud;

use App\Models\CourtCase;

class CaseMetadataMapper
{
    public function forCase(CourtCase $courtCase): array
    {
        return [
            'case_id' => $courtCase->id,
            'case_number' => $courtCase->case_number,
            'year' => $courtCase->year,
            'status' => $courtCase->status?->value ?? $courtCase->status,
            'status_label' => $courtCase->status_label ?? '',
            'chamber_id' => $courtCase->chamber_id ?? '',
            'legal_matter_id' => $courtCase->legal_matter_id ?? '',
            'reporting_judge_user_id' => $courtCase->reporting_judge_user_id ?? '',
            'prosecutor_user_id' => $courtCase->prosecutor_user_id ?? '',
        ];
    }
}
