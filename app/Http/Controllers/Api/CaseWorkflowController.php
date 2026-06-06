<?php

namespace App\Http\Controllers\Api;

use App\Enums\CaseStatus;
use App\Http\Controllers\Controller;
use App\Models\CourtCase;
use Illuminate\Http\Request;

class CaseWorkflowController extends Controller
{
    public function __invoke(Request $request, CourtCase $courtCase)
    {
        $currentStatus = $courtCase->status;

        if (!$currentStatus instanceof CaseStatus) {
            $currentStatus = CaseStatus::fromLabelOrValue(
                is_string($currentStatus) ? $currentStatus : null
            );
        }

        if (!$currentStatus) {
            return response()->json([
                'message' => 'Statut invalide',
            ], 400);
        }

        $next = $currentStatus->next();

        if (!$next) {
            return response()->json([
                'message' => 'Aucune étape suivante disponible',
            ], 400);
        }

        $courtCase->status = $next->value;
        $courtCase->save();

        $courtCase->workflowTransitions()->create([
            'from_status' => $currentStatus->value,
            'to_status' => $next->value,
            'changed_by' => optional($request->user())->id,
            'changed_at' => now(),
            'comment' => $request->input('comment'),
        ]);

        return response()->json([
            'message' => 'Transition effectuée',
            'status' => $next->value,
            'status_label' => $next->label(),
        ]);
    }
}