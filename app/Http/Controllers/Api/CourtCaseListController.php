<?php

namespace App\Http\Controllers\Api;

use App\Exports\CourtCasesExport;
use App\Http\Controllers\Controller;
use App\Services\CourtCaseListService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class CourtCaseListController extends Controller
{
    public function index(Request $request, CourtCaseListService $service)
    {
        $user = $this->resolveTestUser($request);
        $filters = $this->extractFilters($request);

        return view('court-cases.index', $service->build($user, $filters));
    }

   public function exportExcel(Request $request, CourtCaseListService $service)
    {
        $user = $this->resolveTestUser($request);
        $rows = $service->getExportRows($user, $this->extractFilters($request));

        return Excel::download(
            new CourtCasesExport($rows),
            'dossiers_judiciaires.xlsx'
        );
    }
    
    public function exportPdf(Request $request, CourtCaseListService $service)
    {
        $user = $this->resolveTestUser($request);
        $filters = $this->extractFilters($request);

        $data = $service->build($user, $filters, true);
        $rows = $data['rows']->take(100);

        return Pdf::loadView('court-cases.export-pdf', [
            'rows' => $rows,
            'filters' => $filters,
            'pageTitle' => 'Liste filtrée des dossiers judiciaires',
        ])
        ->setPaper('a4', 'landscape')
        ->download('dossiers_judiciaires.pdf');
    }

    protected function extractFilters(Request $request): array
    {
        return [
            'year' => $request->input('year'),
            'status' => $request->input('status'),
            'chamber_id' => $request->input('chamber_id'),
            'procedure_type_id' => $request->input('procedure_type_id'),
            'legal_matter_id' => $request->input('legal_matter_id'),

            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),

            'late_only' => (bool) $request->boolean('late_only'),
            'assigned_only' => (bool) $request->boolean('assigned_only'),
            'unassigned_only' => (bool) $request->boolean('unassigned_only'),

            'search' => $request->input('search'),
            'claimant' => $request->input('claimant'),
            'defendant' => $request->input('defendant'),

            // AJOUT ICI
            'deadline_status' => $request->input('deadline_status'),
        ];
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