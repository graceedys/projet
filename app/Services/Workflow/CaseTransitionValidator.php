<?php

namespace App\Services\Workflow;

use App\Enums\CaseStatus;
use App\Models\CourtCase;
use Illuminate\Validation\ValidationException;

class CaseTransitionValidator
{
    public function validateForStatus(CourtCase $courtCase, CaseStatus $targetStatus): void
    {
        $errors = [];

        switch ($targetStatus) {
            case CaseStatus::DISTRIBUTED:
                $this->required($errors, 'chamber_id', $courtCase->chamber_id, 'La chambre est obligatoire.');
                $this->required($errors, 'distribution_date', $courtCase->distribution_date, 'La date de distribution est obligatoire.');
                break;
            case CaseStatus::REPORTING_JUDGE_ASSIGNED:
                $this->required($errors, 'reporting_judge_user_id', $courtCase->reporting_judge_user_id, 'Le juge rapporteur est obligatoire.');
                $this->required($errors, 'reporting_judge_assigned_at', $courtCase->reporting_judge_assigned_at, 'La date de désignation du juge rapporteur est obligatoire.');
                break;
            case CaseStatus::SENT_TO_PROSECUTION:
                $this->required($errors, 'report_completed', $courtCase->report_completed, 'Le rapport doit être marqué comme finalisé.');
                $this->required($errors, 'draft_decision_completed', $courtCase->draft_decision_completed, 'Le projet d’arrêt doit être marqué comme finalisé.');
                $this->required($errors, 'sent_to_prosecution_at', $courtCase->sent_to_prosecution_at, 'La date de transmission au parquet est obligatoire.');
                break;
            case CaseStatus::PROSECUTION_OPINION_IN_PROGRESS:
                $this->required($errors, 'prosecutor_user_id', $courtCase->prosecutor_user_id, 'L’avocat général est obligatoire.');
                break;
            case CaseStatus::PROSECUTION_OPINION_FINALIZED:
                $this->required($errors, 'prosecution_opinion_completed', $courtCase->prosecution_opinion_completed, 'L’avis du parquet doit être marqué comme finalisé.');
                $this->required($errors, 'prosecution_opinion_finalized_at', $courtCase->prosecution_opinion_finalized_at, 'La date de finalisation de l’avis du parquet est obligatoire.');
                break;
            case CaseStatus::HEARING_SCHEDULED:
                $this->required($errors, 'hearing_date', $courtCase->hearing_date, 'La date d’audience est obligatoire.');
                break;
            case CaseStatus::UNDER_DELIBERATION:
                $this->required($errors, 'deliberation_date', $courtCase->deliberation_date, 'La date de délibéré est obligatoire.');
                break;
            case CaseStatus::DECISION_RENDERED:
                $this->required($errors, 'decision_rendered_flag', $courtCase->decision_rendered_flag, 'La décision doit être marquée comme rendue.');
                $this->required($errors, 'decision_rendered_at', $courtCase->decision_rendered_at, 'La date de décision est obligatoire.');
                $this->required($errors, 'decision_registry_number', $courtCase->decision_registry_number, 'Le numéro de répertoire est obligatoire.');
                break;
            case CaseStatus::CLOSED:
                $this->required($errors, 'decision_signed_flag', $courtCase->decision_signed_flag, 'La décision doit être marquée comme signée.');
                $this->required($errors, 'decision_signed_at', $courtCase->decision_signed_at, 'La date de signature est obligatoire.');
                break;
            default:
                break;
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function required(array &$errors, string $field, mixed $value, string $message): void
    {
        if (empty($value) && $value !== 0 && $value !== false) {
            $errors[$field][] = $message;
        }
    }
}
