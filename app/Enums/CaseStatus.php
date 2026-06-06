<?php

namespace App\Enums;

enum CaseStatus: string
{
    case RECEIVED = 'received';
    case DISTRIBUTED = 'distributed';
    case REPORTING_JUDGE_ASSIGNED = 'reporting_judge_assigned';
    case INSTRUCTION_IN_PROGRESS = 'instruction_in_progress';
    case SENT_TO_PROSECUTION = 'sent_to_prosecution';
    case PROSECUTION_OPINION_IN_PROGRESS = 'prosecution_opinion_in_progress';
    case PROSECUTION_OPINION_FINALIZED = 'prosecution_opinion_finalized';
    case HEARING_SCHEDULED = 'hearing_scheduled';
    case UNDER_DELIBERATION = 'under_deliberation';
    case DECISION_RENDERED = 'decision_rendered';
    case DECISION_SIGNING = 'decision_signing';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::RECEIVED => 'Dossier reçu',
            self::DISTRIBUTED => 'Distribué',
            self::REPORTING_JUDGE_ASSIGNED => 'Affecté au juge rapporteur',
            self::INSTRUCTION_IN_PROGRESS => 'Instruction en cours',
            self::SENT_TO_PROSECUTION => 'Transmis au parquet',
            self::PROSECUTION_OPINION_IN_PROGRESS => 'Avis parquet en cours',
            self::PROSECUTION_OPINION_FINALIZED => 'Avis parquet finalisé',
            self::HEARING_SCHEDULED => 'Audience fixée',
            self::UNDER_DELIBERATION => 'Mis en délibéré',
            self::DECISION_RENDERED => 'Décision rendue',
            self::DECISION_SIGNING => 'Arrêt en signature',
            self::CLOSED => 'Clôturé',
        };
    }

    public function variant(): string
    {
        return match ($this) {
            self::CLOSED => 'closed',
            self::DECISION_RENDERED, self::DECISION_SIGNING => 'success',
            self::SENT_TO_PROSECUTION, self::PROSECUTION_OPINION_IN_PROGRESS => 'warning',
            default => 'pending',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::RECEIVED => self::DISTRIBUTED,
            self::DISTRIBUTED => self::REPORTING_JUDGE_ASSIGNED,
            self::REPORTING_JUDGE_ASSIGNED => self::INSTRUCTION_IN_PROGRESS,
            self::INSTRUCTION_IN_PROGRESS => self::SENT_TO_PROSECUTION,
            self::SENT_TO_PROSECUTION => self::PROSECUTION_OPINION_IN_PROGRESS,
            self::PROSECUTION_OPINION_IN_PROGRESS => self::PROSECUTION_OPINION_FINALIZED,
            self::PROSECUTION_OPINION_FINALIZED => self::HEARING_SCHEDULED,
            self::HEARING_SCHEDULED => self::UNDER_DELIBERATION,
            self::UNDER_DELIBERATION => self::DECISION_RENDERED,
            self::DECISION_RENDERED => self::DECISION_SIGNING,
            self::DECISION_SIGNING => self::CLOSED,
            self::CLOSED => null,
        };
    }

    public static function fromLabelOrValue(?string $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        foreach (self::cases() as $case) {
            if ($case->value === $value || mb_strtolower($case->label()) === mb_strtolower($value)) {
                return $case;
            }
        }

        return null;
    }
}
