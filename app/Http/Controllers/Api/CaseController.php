<?php

namespace App\Http\Controllers\Api;

use App\Enums\CaseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCaseRequest;
use App\Models\CourtCase;
use App\Services\Nextcloud\CaseFolderProvisioner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $status = CaseStatus::fromLabelOrValue($request->string('status')->toString());

        $cases = CourtCase::query()
            ->with([
                'chamber:id,name',
                'legalMatter:id,name',
                'procedureType:id,name',
                'reportingJudge:id,first_name,last_name,email,phone,chamber_id',
                'clerk:id,first_name,last_name,email,phone',
                'parties.person:id,first_name,last_name,other_names,organization_name,address,email,phone',
            ])
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%' . $request->string('search')->toString() . '%';

                $query->where(function ($nested) use ($term) {
                    $nested
                        ->where('case_number', 'like', $term)
                        ->orWhere('subject', 'like', $term)
                        ->orWhereHas('parties.person', function ($partyQuery) use ($term) {
                            $partyQuery
                                ->where('organization_name', 'like', $term)
                                ->orWhere('first_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhere('email', 'like', $term);
                        });
                });
            })
            ->when($status !== null, fn ($query) => $query->where('status', $status->value))
            ->when($request->filled('chamber_id'), fn ($query) => $query->where('chamber_id', $request->integer('chamber_id')))
            ->latest('id')
            ->paginate((int) $request->integer('per_page', 20));

        $cases->getCollection()->transform(fn (CourtCase $courtCase) => $this->transformCase($courtCase));

        return response()->json($cases);
    }

    public function store(StoreCaseRequest $request, CaseFolderProvisioner $provisioner): JsonResponse
    {
        $courtCase = DB::transaction(function () use ($request, $provisioner) {
            $filedAt = Carbon::parse($request->input('filed_at'));
            $year = (int) $filedAt->format('Y');
            $nextOrder = ((int) CourtCase::where('year', $year)->max('order_number')) + 1;
            $caseNumber = sprintf('CS-%s-%04d', $year, $nextOrder);

            $courtCase = CourtCase::create([
                'order_number' => $nextOrder,
                'year' => $year,
                'case_number' => $caseNumber,
                'received_at' => $filedAt,
                'procedure_type_id' => $request->integer('procedure_type_id'),
                'legal_matter_id' => $request->integer('legal_matter_id'),
                'chamber_id' => $request->integer('chamber_id') ?: null,
                'subject' => $request->string('subject')->toString(),
                'challenged_decision_summary' => $request->input('origin_decision_summary'),
                'status' => $request->filled('reporting_judge_id')
                    ? CaseStatus::REPORTING_JUDGE_ASSIGNED
                    : CaseStatus::RECEIVED,
                'judgment_deadline_months' => $request->integer('target_judgment_months', 6),
                'target_judgment_date' => $filedAt->copy()->addMonths($request->integer('target_judgment_months', 6))->toDateString(),
                'reporting_judge_user_id' => $request->integer('reporting_judge_id') ?: null,
                'reporting_judge_assigned_at' => $request->filled('reporting_judge_id') ? now() : null,
                'created_by' => $request->integer('clerk_user_id') ?: optional($request->user())->id,
                'updated_by' => optional($request->user())->id ?: $request->integer('clerk_user_id'),
            ]);

            app(\App\Services\Workflow\NextcloudWorkflowHookService::class)->onCaseCreated($courtCase);

            $courtCase->parties()->createMany(array_filter([
                [
                    'person_id' => $request->integer('claimant_person_id'),
                    'role' => 'claimant',
                    'lawyer_name' => $this->personFullName((int) $request->input('claimant_lawyer_id')) ,
                ],
                [
                    'person_id' => $request->integer('defendant_person_id'),
                    'role' => 'defendant',
                    'lawyer_name' => $this->personFullName((int) $request->input('defendant_lawyer_id')),
                ],
            ], fn ($row) => ! empty($row['person_id'])));

            $courtCase->workflowTransitions()->create([
                'from_status' => null,
                'to_status' => $courtCase->status->value,
                'changed_by' => optional($request->user())->id ?: $request->integer('clerk_user_id'),
                'changed_at' => now(),
                'comment' => 'Création du dossier',
            ]);

            $provisionedCase = $provisioner->provision($courtCase);

            return $provisionedCase->refresh();
        });

        return response()->json(['data' => $this->transformCase($this->loadCaseRelations($courtCase))], 201);
    }

    public function show(CourtCase $courtCase): JsonResponse
    {
        return response()->json(['data' => $this->transformCase($this->loadCaseRelations($courtCase))]);
    }

    private function loadCaseRelations(CourtCase $courtCase): CourtCase
    {
        return $courtCase->load([
            'chamber:id,name',
            'legalMatter:id,name',
            'procedureType:id,name',
            'reportingJudge:id,first_name,last_name,email,phone,chamber_id',
            'reportingJudge.chamber:id,name',
            'clerk:id,first_name,last_name,email,phone',
            'documents',
            'workflowTransitions.user:id,first_name,last_name,email',
            'parties.person:id,first_name,last_name,other_names,organization_name,address,email,phone',
        ]);
    }

    private function transformCase(CourtCase $courtCase): array
    {
        return [
            'id' => $courtCase->id,
            'case_number' => $courtCase->case_number,
            'status' => $courtCase->status?->value,
            'status_label' => $courtCase->status_label,
            'status_variant' => $courtCase->status_variant,
            'subject' => $courtCase->subject,
            'filed_at' => optional($courtCase->received_at)->format('Y-m-d H:i'),
            'matter' => $courtCase->legalMatter ? ['id' => $courtCase->legalMatter->id, 'name' => $courtCase->legalMatter->name] : null,
            'chamber' => $courtCase->chamber ? ['id' => $courtCase->chamber->id, 'name' => $courtCase->chamber->name] : null,
            'procedure_type' => $courtCase->procedureType ? ['id' => $courtCase->procedureType->id, 'name' => $courtCase->procedureType->name] : null,
            'lead_claimant_name' => $courtCase->lead_claimant_name,
            'lead_defendant_name' => $courtCase->lead_defendant_name,
            'reporting_judge' => $courtCase->reportingJudge ? [
                'id' => $courtCase->reportingJudge->id,
                'full_name' => $courtCase->reportingJudge->full_name,
                'email' => $courtCase->reportingJudge->email,
                'current_chamber_name' => $courtCase->reportingJudge->current_chamber_name,
            ] : null,
            'clerk' => $courtCase->clerk ? [
                'id' => $courtCase->clerk->id,
                'full_name' => $courtCase->clerk->full_name,
                'email' => $courtCase->clerk->email,
            ] : null,
            'nextcloud_folder_url' => $courtCase->nextcloud_folder_url,
            'documents' => $courtCase->documents->map(fn ($document) => [
                'id' => $document->id,
                'document_type' => $document->document_type,
                'document_type_label' => $document->document_type_label,
                'file_name' => $document->file_name,
                'status_label' => $document->status_label,
                'url' => $document->url,
            ])->values(),
            'workflow_transitions' => $courtCase->workflowTransitions
                ->sortByDesc('changed_at')
                ->values()
                ->map(fn ($transition) => [
                    'id' => $transition->id,
                    'from_status' => $transition->from_status,
                    'from_status_label' => $transition->from_status_label,
                    'to_status' => $transition->to_status,
                    'to_status_label' => $transition->to_status_label,
                    'performed_by_name' => $transition->performed_by_name,
                    'performed_at' => $transition->performed_at,
                    'comment' => $transition->comment,
                ]),
        ];
    }

    private function personFullName(?int $personId): ?string
    {
        if (empty($personId)) {
            return null;
        }

        $person = \App\Models\Person::find($personId);

        return $person?->full_name;
    }
}
