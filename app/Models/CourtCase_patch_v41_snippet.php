// À fusionner dans app/Models/CourtCase.php

protected $appends = [
    'status_label',
    'status_variant',
    'lead_claimant_name',
    'lead_defendant_name',
    'nextcloud_folder_url',
    'processing_duration_days',
    'is_late',
    'days_remaining',
];

public function workflowTransitions(): HasMany
{
    return $this->hasMany(WorkflowTransition::class, 'court_case_id')->latest();
}

public function documents(): HasMany
{
    return $this->hasMany(CaseDocument::class, 'court_case_id')->latest();
}

public function getProcessingDurationDaysAttribute(): ?int
{
    if ($this->received_at && $this->decision_rendered_at) {
        return $this->received_at->diffInDays($this->decision_rendered_at);
    }
    return null;
}

public function getIsLateAttribute(): bool
{
    return !empty($this->target_judgment_date)
        && empty($this->decision_rendered_at)
        && now()->gt($this->target_judgment_date);
}

public function getDaysRemainingAttribute(): ?int
{
    if (!$this->target_judgment_date || $this->decision_rendered_at) {
        return null;
    }
    return now()->diffInDays($this->target_judgment_date, false);
}
