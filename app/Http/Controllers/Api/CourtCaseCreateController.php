<?php

namespace App\Http\Controllers\Api;

use App\Enums\CaseStatus;
use App\Http\Controllers\Controller;
use App\Models\CaseParty;
use App\Models\Chamber;
use App\Models\CourtCase;
use App\Models\LegalMatter;
use App\Models\Person;
use App\Models\ProcedureType;
use App\Models\WorkflowTransition;
use App\Services\NextcloudService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AuditLog;

class CourtCaseCreateController extends Controller
{
    public function create()
    {
        return view('court-cases.create', [
            'pageTitle' => 'Nouveau dossier',
            'procedureTypes' => ProcedureType::orderBy('name')->get(),
            'legalMatters' => LegalMatter::orderBy('name')->get(),
            'chambers' => Chamber::orderBy('name')->get(),
            'persons' => Person::orderBy('last_name')->orderBy('first_name')->get(),
            'profileRole' => request('as_role', 'registry'),
        ]);
    }

    public function store(Request $request, NextcloudService $nextcloudService)
    {
        $data = $request->validate([
            'year' => ['required', 'integer'],
            //'case_number' => ['required', 'string', 'max:100'],
            'case_number' => ['nullable', 'string', 'max:100'],
            'registry_number' => ['nullable', 'string', 'max:100'],
            'received_at' => ['nullable', 'date'],
            'procedure_type_id' => ['nullable', 'integer', 'exists:procedure_types,id'],
            'legal_matter_id' => ['nullable', 'integer', 'exists:legal_matters,id'],
            'chamber_id' => ['nullable', 'integer', 'exists:chambers,id'],
            'subject' => ['nullable', 'string'],
            'challenged_decision_summary' => ['nullable', 'string'],
            'source_court_name' => ['nullable', 'string', 'max:255'],
            'claimant_name' => ['required', 'string', 'max:255'],
            'defendant_name' => ['required', 'string', 'max:255'],
            'priority' => ['nullable', 'string'],
            //'claimant_person_id' => ['nullable', 'integer', 'exists:people,id'],
            //'defendant_person_id' => ['nullable', 'integer', 'exists:people,id'],
        ]);

        /*$courtCase = DB::transaction(function () use ($data) {
            $courtCase = CourtCase::create([
                'order_number' => CourtCase::where('year', $data['year'])->max('order_number') + 1,
                'year' => $data['year'],
                'case_number' => $data['case_number'],*/
        $courtCase = DB::transaction(function () use ($data) {

            $year = (int) ($data['year'] ?? now()->year);

            $nextOrderNumber = (CourtCase::where('year', $year)->max('order_number') ?? 0) + 1;

            $caseNumber = str_pad($nextOrderNumber, 4, '0', STR_PAD_LEFT) . '/' . $year;

            $courtCase = CourtCase::create([
                'order_number' => $nextOrderNumber,
                'year' => $year,
                'case_number' => $caseNumber,
                'registry_number' => $data['registry_number'] ?? null,
                'received_at' => $data['received_at'] ?? now(),
                'procedure_type_id' => $data['procedure_type_id'] ?? null,
                'legal_matter_id' => $data['legal_matter_id'] ?? null,
                'chamber_id' => $data['chamber_id'] ?? null,
                'subject' => $data['subject'] ?? 'Nouveau dossier judiciaire',
                'priority' => $data['priority'] ?? 'normal',
                'challenged_decision_summary' => $data['challenged_decision_summary'] ?? null,
                'source_court_name' => $data['source_court_name'] ?? null,
                'status' => CaseStatus::RECEIVED->value,
                'created_by' => 1,
                'updated_by' => 1,
            ]);

            /*if (!empty($data['claimant_person_id'])) {
                CaseParty::create([
                    'court_case_id' => $courtCase->id,
                    'person_id' => $data['claimant_person_id'],
                    'role' => 'claimant',
                ]);
            }

            if (!empty($data['defendant_person_id'])) {
                CaseParty::create([
                    'court_case_id' => $courtCase->id,
                    'person_id' => $data['defendant_person_id'],
                    'role' => 'defendant',
                ]);
            }*/

            $claimant = Person::firstOrCreate(
                [
                    'organization_name' => trim($data['claimant_name']),
                ],
                [
                    'type' => 'individual',
                ]
            );

            $defendant = Person::firstOrCreate(
                [
                    'organization_name' => trim($data['defendant_name']),
                ],
                [
                    'type' => 'individual',
                ]
            );

            CaseParty::create([
                'court_case_id' => $courtCase->id,
                'person_id' => $claimant->id,
                'role' => 'claimant',
            ]);

            CaseParty::create([
                'court_case_id' => $courtCase->id,
                'person_id' => $defendant->id,
                'role' => 'defendant',
            ]);

            WorkflowTransition::create([
                'court_case_id' => $courtCase->id,
                'action' => 'reception',
                'from_status' => null,
                'to_status' => CaseStatus::RECEIVED->value,
                'performed_by' => 1,
                'metadata' => json_encode([
                    'message' => 'Création et réception initiale du dossier',
                ]),
                'changed_at' => now(),
            ]);

            AuditLog::create([
                'court_case_id' => $courtCase->id,
                'user_id' => 1,
                'event_type' => 'creation_dossier',
                'entity_type' => 'court_case',
                'entity_id' => $courtCase->id,
                'old_values' => json_encode([]),
                'new_values' => json_encode([
                    'case_number' => $courtCase->case_number,
                    'year' => $courtCase->year,
                    'status' => $courtCase->status,
                ]),
                'created_at' => now(),
            ]);

            return $courtCase;
        });

        try {
            $nextcloudService->ensureCaseFolderExists($courtCase);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()
            ->route('court-cases.show', ['courtCase' => $courtCase->id])
            ->with('success', 'Dossier créé avec succès.');
    }
}