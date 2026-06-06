<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'procedure_type_id' => ['required', 'exists:procedure_types,id'],
            'legal_matter_id' => ['required', 'exists:legal_matters,id'],
            'chamber_id' => ['nullable', 'exists:chambers,id'],
            'filed_at' => ['required', 'date'],
            'subject' => ['required', 'string'],
            'origin_decision_summary' => ['nullable', 'string'],
            'claimant_person_id' => ['required', 'exists:people,id'],
            'claimant_lawyer_id' => ['nullable', 'exists:people,id'],
            'defendant_person_id' => ['required', 'exists:people,id'],
            'defendant_lawyer_id' => ['nullable', 'exists:people,id'],
            'clerk_user_id' => ['nullable', 'exists:users,id'],
            'reporting_judge_id' => ['nullable', 'exists:users,id'],
            'target_judgment_months' => ['nullable', 'integer', 'min:1', 'max:36'],
            'priority' => ['nullable', 'in:normale,haute,urgente'],
        ];
    }
}
