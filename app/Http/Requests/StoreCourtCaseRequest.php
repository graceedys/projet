<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCourtCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'year' => ['required', 'integer', 'min:2000'],
            'registry_number' => ['nullable', 'string', 'max:50'],
            'received_at' => ['required', 'date'],
            'procedure_type_id' => ['required', 'exists:procedure_types,id'],
            'legal_matter_id' => ['required', 'exists:legal_matters,id'],
            'subject' => ['required', 'string'],
            'challenged_decision_summary' => ['nullable', 'string'],
            'source_court_name' => ['nullable', 'string', 'max:255'],
            'parties' => ['array'],
            'parties.*.person_id' => ['required', 'exists:people,id'],
            'parties.*.role' => ['required', 'in:plaintiff,defendant,intervener'],
            'parties.*.lawyer_name' => ['nullable', 'string', 'max:255'],
            'parties.*.lawyer_email' => ['nullable', 'email', 'max:255'],
            'parties.*.lawyer_phone' => ['nullable', 'string', 'max:50'],
        ];
    }
}
