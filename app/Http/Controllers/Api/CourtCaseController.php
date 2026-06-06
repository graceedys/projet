<?php

namespace App\Http\Controllers\Api;

use App\Enums\CaseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourtCaseRequest;
use App\Models\CourtCase;
use App\Services\Nextcloud\CaseFolderProvisioner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CourtCaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cases = CourtCase::query()
            ->with(['chamber', 'legalMatter', 'procedureType', 'reportingJudge', 'prosecutor'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('case_number'), fn ($q) => $q->where('case_number', 'like', '%' . $request->string('case_number') . '%'))
            ->latest('id')
            ->paginate(20);

        return response()->json($cases);
    }

    public function store(StoreCourtCaseRequest $request, CaseFolderProvisioner $provisioner): JsonResponse
    {
        $courtCase = DB::transaction(function () use ($request, $provisioner) {
            $year = (int) $request->integer('year');
            $nextOrder = ((int) CourtCase::whereYear('received_at', $year)->max('order_number')) + 1;
            $caseNumber = sprintf('%03d%s', $nextOrder, $year);

            $courtCase = CourtCase::create([
                'order_number' => $nextOrder,
                'year' => $year,
                'case_number' => $caseNumber,
                'registry_number' => $request->input('registry_number'),
                'received_at' => $request->date('received_at'),
                'procedure_type_id' => $request->integer('procedure_type_id'),
                'legal_matter_id' => $request->integer('legal_matter_id'),
                'subject' => $request->string('subject'),
                'challenged_decision_summary' => $request->input('challenged_decision_summary'),
                'source_court_name' => $request->input('source_court_name'),
                'status' => CaseStatus::RECEIVED,
                'created_by' => optional($request->user())->id,
                'updated_by' => optional($request->user())->id,
            ]);

            foreach ($request->input('parties', []) as $party) {
                $courtCase->parties()->create($party);
            }

            $courtCase->workflowHistory()->create([
                'from_status' => null,
                'to_status' => CaseStatus::RECEIVED->value,
                'changed_by' => optional($request->user())->id,
                'changed_at' => now(),
                'comment' => 'Création du dossier',
            ]);

            return $provisioner->provision($courtCase);
        });

        return response()->json($courtCase->load('parties'), 201);
    }

    public function show(CourtCase $courtCase): JsonResponse
    {
        return response()->json(
            $courtCase->load(['parties.person', 'documents', 'hearings', 'workflowHistory'])
        );
    }
}
