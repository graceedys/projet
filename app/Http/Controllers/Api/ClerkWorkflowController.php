<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourtCase;
use App\Services\ClerkWorkflowService;
use App\Services\NextcloudService;
use Illuminate\Http\Request;

class ClerkWorkflowController extends Controller
{
    public function reception(Request $request, CourtCase $courtCase, ClerkWorkflowService $service)
    {
        $data = $request->validate([
            'received_at' => ['nullable', 'date'],
        ]);

        $service->reception($courtCase, $data, $this->actor($request));

        return redirect()->route('court-cases.show', ['courtCase' => $courtCase->id] + $request->query())
            ->with('success', 'Réception enregistrée.');
    }

    public function distribution(Request $request, CourtCase $courtCase, ClerkWorkflowService $service)
    {
        $data = $request->validate([
            'chamber_id' => ['nullable', 'integer', 'exists:chambers,id'],
            'distribution_date' => ['nullable', 'date'],
            'judgment_deadline_months' => ['nullable', 'integer'],
            'target_judgment_date' => ['nullable', 'date'],
        ]);

        $service->distribution($courtCase, $data, $this->actor($request));

        return redirect()->route('court-cases.show', ['courtCase' => $courtCase->id] + $request->query())
            ->with('success', 'Distribution enregistrée.');
    }

    public function instruction(Request $request, CourtCase $courtCase, ClerkWorkflowService $service)
    {
        $data = $request->validate([
            'reporting_judge_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'reporting_judge_assigned_at' => ['nullable', 'date'],
            'request_notified_at' => ['nullable', 'date'],
            'response_memo_received_at' => ['nullable', 'date'],
            'response_memo_notified_at' => ['nullable', 'date'],
            'report_finalized_at' => ['nullable', 'date'],
            'draft_decision_finalized_at' => ['nullable', 'date'],
            'sent_to_prosecution_at' => ['nullable', 'date'],
        ]);

        $service->instruction($courtCase, $data, $this->actor($request));

        return redirect()->route('court-cases.show', ['courtCase' => $courtCase->id] + $request->query())
            ->with('success', 'Instruction enregistrée.');
    }

    public function prosecution(Request $request, CourtCase $courtCase, ClerkWorkflowService $service)
    {
        $data = $request->validate([
            'prosecutor_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'prosecutor_assigned_at' => ['nullable', 'date'],
            'prosecution_opinion_finalized_at' => ['nullable', 'date'],
            'returned_to_registry_at' => ['nullable', 'date'],
        ]);

        $service->prosecution($courtCase, $data, $this->actor($request));

        return redirect()->route('court-cases.show', ['courtCase' => $courtCase->id] + $request->query())
            ->with('success', 'Avis du parquet enregistré.');
    }

    public function judgment(Request $request, CourtCase $courtCase, ClerkWorkflowService $service)
    {
        $data = $request->validate([
            'hearing_date' => ['nullable', 'date'],
            'deliberation_date' => ['nullable', 'date'],
            'decision_rendered_at' => ['nullable', 'date'],
            'decision_registry_number' => ['nullable', 'string', 'max:255'],
            'decision_summary' => ['nullable', 'string'],
            'decision_signed_at' => ['nullable', 'date'],
            'closed_at' => ['nullable', 'date'],
        ]);

        $service->judgment($courtCase, $data, $this->actor($request));

        return redirect()->route('court-cases.show', ['courtCase' => $courtCase->id] + $request->query())
            ->with('success', 'Jugement enregistré.');
    }

    public function provisionNextcloud(CourtCase $courtCase, NextcloudService $nextcloudService)
    {
        $nextcloudService->ensureCaseFolderExists($courtCase);

        return back()->with('success', 'Dossier Nextcloud créé.');
    }

    public function syncNextcloudMetadata(CourtCase $courtCase, NextcloudService $nextcloudService)
    {
        $nextcloudService->syncCaseMetadata($courtCase);

        return back()->with('success', 'Métadonnées synchronisées.');
    }

   protected function actor(Request $request): object
    {
        $user = $request->user();

        if ($user) {
            return $user->loadMissing(['role']);
        }

        $role = $request->input('as_role', 'registry');

        return (object) [
            'id' => 1,
            'role_code' => $role,
            'role' => (object) [
                'code' => $role,
                'name' => ucfirst($role),
            ],
        ];
    }
}