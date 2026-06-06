<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourtCase;
use App\Services\WorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    protected function actor(Request $request): object
    {
        $user = $request->user();

        if ($user) {
            return $user->loadMissing('role');
        }

        $role = $request->input('as_role', 'registry');

        return (object) [
            'id' => 1,
            'role' => $role,
            'role_code' => $role,
        ];
    }

    public function assignJudge(Request $request, CourtCase $courtCase, WorkflowService $service): RedirectResponse
    {
        $request->validate([
            'judge_id' => ['required', 'integer'],
            'comment' => ['nullable', 'string'],
        ]);

        $service->assignJudge($courtCase, (int) $request->judge_id, $request->comment, $this->actor($request));

        return back()->with('success', 'Juge rapporteur affecté.');
    }

    public function submitReport(Request $request, CourtCase $courtCase, WorkflowService $service): RedirectResponse
    {
        $service->submitReport($courtCase, $this->actor($request), $request->input('comment'));

        return back()->with('success', 'Rapport transmis.');
    }

    public function sendToProsecution(Request $request, CourtCase $courtCase, WorkflowService $service): RedirectResponse
    {
        $service->sendToProsecution($courtCase, $this->actor($request), $request->input('comment'));

        return back()->with('success', 'Dossier transmis au parquet.');
    }

    public function registerOpinion(Request $request, CourtCase $courtCase, WorkflowService $service): RedirectResponse
    {
        $service->registerOpinion($courtCase, $this->actor($request), $request->input('comment'));

        return back()->with('success', 'Avis du parquet enregistré.');
    }

    public function scheduleHearing(Request $request, CourtCase $courtCase, WorkflowService $service): RedirectResponse
    {
        $request->validate([
            'hearing_date' => ['required', 'date'],
            'comment' => ['nullable', 'string'],
        ]);

        $service->scheduleHearing($courtCase, $request->hearing_date, $this->actor($request), $request->comment);

        return back()->with('success', 'Audience programmée.');
    }

    public function renderDecision(Request $request, CourtCase $courtCase, WorkflowService $service): RedirectResponse
    {
        $service->renderDecision($courtCase, $this->actor($request), $request->input('comment'));

        return back()->with('success', 'Décision enregistrée.');
    }

    public function close(Request $request, CourtCase $courtCase, WorkflowService $service): RedirectResponse
    {
        $service->close($courtCase, $this->actor($request), $request->input('comment'));

        return back()->with('success', 'Dossier clôturé.');
    }
}