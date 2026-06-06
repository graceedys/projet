<?php

namespace App\Http\Controllers\Api;

use App\Enums\CaseStatus;
use App\Http\Controllers\Controller;
use App\Models\CourtCase;
use App\Services\Workflow\CaseFormStateService;
use App\Services\Workflow\CaseWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaseStepController extends Controller
{
    public function __construct(
        private readonly CaseWorkflowService $workflowService,
        private readonly CaseFormStateService $formStateService,
    ) {}

    public function formState(CourtCase $courtCase): JsonResponse
    {
        return response()->json(['data' => $this->formStateService->for($courtCase)]);
    }

    public function updateReception(Request $request, CourtCase $courtCase): JsonResponse
    {
        return response()->json(['data' => $this->workflowService->updateReception($courtCase, $request->all(), optional($request->user())->id)]);
    }

    public function updateDistribution(Request $request, CourtCase $courtCase): JsonResponse
    {
        return response()->json(['data' => $this->workflowService->updateDistribution($courtCase, $request->all(), optional($request->user())->id)]);
    }

    public function updateInstruction(Request $request, CourtCase $courtCase): JsonResponse
    {
        return response()->json(['data' => $this->workflowService->updateInstruction($courtCase, $request->all(), optional($request->user())->id)]);
    }

    public function updateProsecution(Request $request, CourtCase $courtCase): JsonResponse
    {
        return response()->json(['data' => $this->workflowService->updateProsecution($courtCase, $request->all(), optional($request->user())->id)]);
    }

    public function updateJudgment(Request $request, CourtCase $courtCase): JsonResponse
    {
        return response()->json(['data' => $this->workflowService->updateJudgment($courtCase, $request->all(), optional($request->user())->id)]);
    }

    public function transition(Request $request, CourtCase $courtCase): JsonResponse
    {
        $target = $request->filled('to_status')
            ? CaseStatus::fromLabelOrValue($request->string('to_status')->toString())
            : null;

        $case = $this->workflowService->transition(
            $courtCase,
            $target,
            optional($request->user())->id,
            $request->input('comment')
        );

        return response()->json(['message' => 'Transition effectuée', 'data' => $case]);
    }
}
