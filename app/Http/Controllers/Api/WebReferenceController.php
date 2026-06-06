<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chamber;
use App\Models\LegalMatter;
use App\Models\ProcedureType;
use App\Models\User;
use Illuminate\Http\Request;

class WebReferenceController extends Controller
{
    protected function viewData(Request $request, array $data = []): array
    {
        $role = $request->input('as_role', 'president');

        return array_merge($data, [
            'profileRole' => $role,
            'profileMenu' => [
                ['route' => 'dashboard', 'label' => 'Dashboard'],
                ['route' => 'court-cases.index', 'label' => 'Dossiers'],
                ['route' => 'references.index', 'label' => 'Référentiels'],
            ],
        ]);
    }

    public function index(Request $request)
    {
        return view('references.index', $this->viewData($request));
    }

    public function chambers(Request $request)
    {
        return view('references.chambers', $this->viewData($request, [
            'rows' => Chamber::orderBy('name')->get(),
            'pageTitle' => 'Référentiel des chambres',
        ]));
    }

    public function legalMatters(Request $request)
    {
        return view('references.legal-matters', $this->viewData($request, [
            'rows' => LegalMatter::orderBy('name')->get(),
            'pageTitle' => 'Référentiel des matières',
        ]));
    }

    public function procedureTypes(Request $request)
    {
        return view('references.procedure-types', $this->viewData($request, [
            'rows' => ProcedureType::orderBy('name')->get(),
            'pageTitle' => 'Référentiel des types de procédure',
        ]));
    }

    public function users(Request $request)
    {
        return view('references.users', $this->viewData($request, [
            'rows' => User::orderBy('first_name')->orderBy('last_name')->get(),
            'pageTitle' => 'Référentiel des utilisateurs',
        ]));
    }
}