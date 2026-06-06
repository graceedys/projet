<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourtCase;
use App\Services\CourtCaseDetailService;
use Illuminate\Http\Request;

class CourtCaseDetailController extends Controller
{
    /*public function show(Request $request, CourtCase $courtCase, CourtCaseDetailService $service)
    {
        $user = $this->resolveTestUser($request);

        $data = $service->build($courtCase, $user);

        $data['auditLogs'] = $courtCase->auditLogs()
            ->latest('created_at')
            ->take(20)
            ->get();

        return view('court-cases.show', $data);
    }*/
    
    public function show(Request $request, CourtCase $courtCase, CourtCaseDetailService $service)
    {
        $user = $this->resolveTestUser($request);

        $courtCase->loadMissing([
            'chamber',
            'procedureType',
            'legalMatter',
            'reportingJudge',
            'prosecutor',
            'parties.person',
            'workflowTransitions',
            'workflowNotifications',
        ]);

        $data = $service->build($courtCase, $user);

        $data['workflowTransitions'] = $courtCase->workflowTransitions()
            ->latest('changed_at')
            ->take(30)
            ->get();

        $data['notifications'] = $courtCase->workflowNotifications()
            ->latest()
            ->take(20)
            ->get();

        $data['auditLogs'] = $courtCase->auditLogs()
            ->latest('created_at')
            ->take(20)
            ->get();

        $data['pageTitle'] = 'Fiche dossier 360°';

        return view('court-cases.show', $data);
    }

   protected function resolveTestUser(Request $request): object
    {
        $authUser = $request->user();

        if ($authUser) {
            return $authUser->loadMissing(['role', 'chamber']);
        }

        $role = $request->input('as_role', 'president');

        return (object) [
            'id' => 1,
            'role' => $role,
            'role_code' => $role,
            'chamber' => null,
            'chamber_id' => null,
        ];
    }
    
}