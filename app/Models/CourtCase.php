<?php

namespace App\Models;

use App\Enums\CaseStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourtCase extends Model
{
    use HasFactory;

    protected $table = 'court_cases';

    protected $fillable = [
        'order_number',
        'year',
        'case_number',
        'registry_number',
        'received_at',
        'procedure_type_id',
        'legal_matter_id',
        'chamber_id',
        'subject',
        'challenged_decision_summary',
        'source_court_name',
        'status',
        'distribution_date',
        'judgment_deadline_months',
        'target_judgment_date',
        'reporting_judge_user_id',
        'reporting_judge_assigned_at',
        'prosecutor_user_id',
        'prosecutor_assigned_at',
        'request_notified_at',
        'response_memo_received_at',
        'response_memo_notified_at',
        'report_finalized_at',
        'draft_decision_finalized_at',
        'sent_to_prosecution_at',
        'prosecution_opinion_finalized_at',
        'returned_to_registry_at',
        'hearing_date',
        'deliberation_date',
        'decision_rendered_at',
        'decision_registry_number',
        'decision_summary',
        'decision_signed_at',
        'closed_at',
        'nextcloud_folder_path',
        'nextcloud_share_url',
        'created_by',
        'updated_by',
    ];

    protected $appends = [
        'status_label',
        'status_variant',
        'lead_claimant_name',
        'lead_defendant_name',
        'nextcloud_folder_url',
        'current_step',
        'current_step_label',
        'workflow_alerts',
        'workflow_alert_level',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'distribution_date' => 'datetime',
        'target_judgment_date' => 'date',
        'reporting_judge_assigned_at' => 'datetime',
        'prosecutor_assigned_at' => 'datetime',
        'request_notified_at' => 'datetime',
        'response_memo_received_at' => 'datetime',
        'response_memo_notified_at' => 'datetime',
        'report_finalized_at' => 'datetime',
        'draft_decision_finalized_at' => 'datetime',
        'sent_to_prosecution_at' => 'datetime',
        'prosecution_opinion_finalized_at' => 'datetime',
        'returned_to_registry_at' => 'datetime',
        'hearing_date' => 'datetime',
        'deliberation_date' => 'datetime',
        'decision_rendered_at' => 'datetime',
        'decision_signed_at' => 'datetime',
        'closed_at' => 'datetime',
        'status' => CaseStatus::class,
    ];

    public function procedureType(): BelongsTo
    {
        return $this->belongsTo(ProcedureType::class);
    }

    public function legalMatter(): BelongsTo
    {
        return $this->belongsTo(LegalMatter::class);
    }

    public function chamber(): BelongsTo
    {
        return $this->belongsTo(Chamber::class);
    }

    public function reportingJudge(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporting_judge_user_id');
    }

    public function prosecutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prosecutor_user_id');
    }

    public function clerk(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parties(): HasMany
    {
        return $this->hasMany(CaseParty::class, 'court_case_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CaseDocument::class, 'court_case_id');
    }

    public function hearings(): HasMany
    {
        return $this->hasMany(Hearing::class, 'court_case_id');
    }

    public function workflowHistory(): HasMany
    {
        return $this->hasMany(WorkflowTransition::class, 'court_case_id');
    }

    public function workflowTransitions(): HasMany
    {
        return $this->hasMany(WorkflowTransition::class, 'court_case_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'court_case_id');
    }

    public function workflowNotifications(): HasMany
    {
        return $this->hasMany(WorkflowNotification::class, 'court_case_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return ($this->status instanceof CaseStatus)
            ? $this->status->label()
            : (string) $this->status;
    }

    public function getStatusVariantAttribute(): string
    {
        return ($this->status instanceof CaseStatus)
            ? $this->status->variant()
            : 'secondary';
    }

    public function getLeadClaimantNameAttribute(): ?string
    {
        $party = $this->relationLoaded('parties')
            ? $this->parties->firstWhere('role', 'claimant')
            : $this->parties()->with('person')->where('role', 'claimant')->first();

        return $party?->person?->display_name;
    }

    public function getLeadDefendantNameAttribute(): ?string
    {
        $party = $this->relationLoaded('parties')
            ? $this->parties->firstWhere('role', 'defendant')
            : $this->parties()->with('person')->where('role', 'defendant')->first();

        return $party?->person?->display_name;
    }

    public function getNextcloudFolderUrlAttribute(): ?string
    {
        return $this->nextcloud_share_url;
    }

    public function computeWorkflowStatus(): string
    {
        if ($this->closed_at) {
            return 'closed';
        }

        if ($this->decision_rendered_at) {
            return 'decision_rendered';
        }

        if ($this->hearing_date) {
            return 'hearing_scheduled';
        }

        if ($this->prosecution_opinion_finalized_at) {
            return 'prosecution_opinion_finalized';
        }

        if ($this->sent_to_prosecution_at) {
            return 'sent_to_prosecution';
        }

        if ($this->reporting_judge_user_id) {
            return 'instruction_in_progress';
        }

        if ($this->distribution_date) {
            return 'distributed';
        }

        return 'received';
    }

    protected static function booted(): void
    {
        static::saving(function ($courtCase) {
            $courtCase->status = $courtCase->computeWorkflowStatus();
        });
    }

    public function getCurrentStepAttribute(): string
    {
        /*
        On donne priorité aux données métier réellement saisies
        avant de regarder le status technique.
        */

        // 5. Jugement terminé
        if (
            $this->closed_at ||
            $this->decision_signed_at ||
            $this->decision_rendered_at
        ) {
            return 'judgment';
        }

        // 4. Parquet terminé
        if (
            $this->prosecution_opinion_finalized_at ||
            $this->returned_to_registry_at
        ) {
            return 'judgment';
        }

        // 3. Instruction terminée
        if (
            $this->report_finalized_at ||
            $this->draft_decision_finalized_at ||
            $this->sent_to_prosecution_at
        ) {
            return 'prosecution';
        }

        // 2. Distribution terminée
        if (
            $this->distribution_date &&
            $this->chamber_id
        ) {
            return 'instruction';
        }

        // 1. Réception terminée
        if ($this->received_at) {
            return 'distribution';
        }

        // fallback via status
        $status = $this->status instanceof \App\Enums\CaseStatus
            ? $this->status->value
            : (string) $this->status;

        return match ($status) {
            'closed' => 'completed',
            default => 'reception',
        };
    }
    public function getCurrentStepLabelAttribute(): string
    {
        return match ($this->current_step) {
            'reception' => 'Réception',
            'distribution' => 'Distribution',
            'instruction' => 'Instruction',
            'prosecution' => 'Parquet général',
            'judgment' => 'Jugement',
            'completed' => 'Terminé',
            default => 'Inconnu',
        };
    }

    public function getWorkflowAlertsAttribute(): array
    {
        $alerts = [];

        if (!$this->received_at) {
            $alerts[] = [
                'level' => 'danger',
                'message' => 'Le dossier n’a pas encore de date de réception.',
            ];
        }

        if ($this->received_at && !$this->distribution_date) {
            $alerts[] = [
                'level' => 'warning',
                'message' => 'Le dossier est reçu mais pas encore distribué.',
            ];
        }

        if ($this->distribution_date && !$this->reporting_judge_user_id) {
            $alerts[] = [
                'level' => 'warning',
                'message' => 'Aucun juge rapporteur n’est encore affecté.',
            ];
        }

        if ($this->sent_to_prosecution_at && !$this->prosecution_opinion_finalized_at) {
            $alerts[] = [
                'level' => 'warning',
                'message' => 'Le dossier est transmis au parquet, mais l’avis n’est pas encore finalisé.',
            ];
        }

        if ($this->target_judgment_date && !$this->decision_rendered_at && now()->greaterThan($this->target_judgment_date)) {
            $alerts[] = [
                'level' => 'danger',
                'message' => 'Le délai cible de jugement est dépassé.',
            ];
        }

        if ($this->decision_rendered_at && !$this->decision_signed_at) {
            $alerts[] = [
                'level' => 'info',
                'message' => 'La décision est rendue mais pas encore signée.',
            ];
        }

        return $alerts;
    }

    public function getWorkflowAlertLevelAttribute(): string
    {
        $levels = collect($this->workflow_alerts)->pluck('level');

        if ($levels->contains('danger')) {
            return 'danger';
        }

        if ($levels->contains('warning')) {
            return 'warning';
        }

        if ($levels->contains('info')) {
            return 'info';
        }

        return 'success';
    }

    protected function resolveCurrentStepFromDates(): string
    {
        if ($this->closed_at) {
            return 'completed';
        }

        if ($this->decision_signed_at || $this->decision_rendered_at) {
            return 'judgment';
        }

        if ($this->hearing_date || $this->deliberation_date) {
            return 'judgment';
        }

        if ($this->prosecution_opinion_finalized_at || $this->returned_to_registry_at) {
            return 'judgment';
        }

        if ($this->sent_to_prosecution_at || $this->prosecutor_assigned_at) {
            return 'prosecution';
        }

        if (
            $this->reporting_judge_user_id ||
            $this->reporting_judge_assigned_at ||
            $this->report_finalized_at
        ) {
            return 'instruction';
        }

        if ($this->distribution_date) {
            return 'distribution';
        }

        return 'reception';
    }

    public function getDeadlineStatusAttribute(): string
    {
        if ($this->closed_at || $this->status === 'closed') {
            return 'closed';
        }

        if (!$this->target_judgment_date) {
            return 'no_deadline';
        }

        $today = now()->startOfDay();
        $target = \Carbon\Carbon::parse($this->target_judgment_date)->startOfDay();

        if ($target->lt($today)) {
            return 'overdue';
        }

        if ($target->diffInDays($today) <= 180) {
            return 'due_soon';
        }

        return 'on_track';
    }

    public function getDeadlineStatusLabelAttribute(): string
    {
        return match ($this->deadline_status) {
            'overdue' => 'En retard',
            'due_soon' => 'Échéance proche',
            'on_track' => 'Dans les délais',
            'closed' => 'Clôturé',
            default => 'Sans échéance',
        };
    }

    public function getDeadlineBadgeClassAttribute(): string
    {
        return match ($this->deadline_status) {
            'overdue' => 'text-bg-danger',
            'due_soon' => 'text-bg-warning',
            'on_track' => 'text-bg-success',
            'closed' => 'text-bg-dark',
            default => 'text-bg-secondary',
        };
    }
}