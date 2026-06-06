<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{

    public function index1(Request $request, DashboardService $dashboardService)
    {
        $user = $this->resolveTestUser($request);

        $filters = [
            'year' => $request->input('year'),
            'status' => $request->input('status'),
            'chamber_id' => $request->input('chamber_id'),
            'procedure_type_id' => $request->input('procedure_type_id'),
            'legal_matter_id' => $request->input('legal_matter_id'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'late_only' => (bool) $request->boolean('late_only'),
            'assigned_only' => (bool) $request->boolean('assigned_only'),
        ];

        return view('dashboard.index', $dashboardService->build($user, $filters));
    }

    public function index(Request $request, DashboardService $dashboardService)
    {
        $user = $this->resolveTestUser($request);

       $filters = [
            // Recherche dashboard
            'search' => $request->input('search'),

            // Filtres stratégiques
            'year' => $request->input('year'),
            'legal_matter_id' => $request->input('legal_matter_id'),
            'deadline_status' => $request->input('deadline_status'),

            // Filtres existants
            'status' => $request->input('status'),
            'chamber_id' => $request->input('chamber_id'),
            'procedure_type_id' => $request->input('procedure_type_id'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),

            'late_only' => (bool) $request->boolean('late_only'),
            'assigned_only' => (bool) $request->boolean('assigned_only'),
        ];

        $alerts = \App\Models\CourtCase::query()
        ->with(['chamber:id,name', 'reportingJudge:id,first_name,last_name,email'])
        ->where(function ($query) {
            $query
                ->where(function ($q) {
                    $q->whereNotNull('received_at')
                        ->whereNull('distribution_date');
                })
                ->orWhere(function ($q) {
                    $q->whereNotNull('distribution_date')
                        ->whereNull('reporting_judge_user_id');
                })
                ->orWhere(function ($q) {
                    $q->whereNotNull('sent_to_prosecution_at')
                        ->whereNull('prosecution_opinion_finalized_at');
                })
                ->orWhere(function ($q) {
                    $q->whereNotNull('decision_rendered_at')
                        ->whereNull('decision_signed_at');
                })
                ->orWhere(function ($q) {
                    $q->whereNotNull('target_judgment_date')
                        ->whereDate('target_judgment_date', '<', now())
                        ->where('status', '!=', 'closed');
                });
        })
        ->latest('updated_at')
        ->limit(5)
        ->get();

        $notifications = \App\Models\WorkflowNotification::with('courtCase')
        ->where('is_read', false)
        ->latest()
        ->take(10)
        ->get();

        $data['alerts'] = $alerts;

        $notificationsCount = \App\Models\WorkflowNotification::where('is_read', false)
        ->whereHas('courtCase', function ($q) use ($user) {
            $role = $user->role_code ?? $user->role?->code;

            if ($role === 'chamber_president') {
                $q->where('chamber_id', $user->chamber_id);
            }

            if ($role === 'judge') {
                $q->where('reporting_judge_user_id', $user->id);
            }

            if ($role === 'prosecution') {
                $q->whereNotNull('sent_to_prosecution_at');
            }
        })
        ->count();

        $data = $dashboardService->build($user, $filters);

        return view('dashboard.fast', [
            'pageTitle' => $data['pageTitle'] ?? 'Tableau de bord stratégique',
            'legalMatters' => \App\Models\LegalMatter::orderBy('name')->get(),
            'role' => $data['role'] ?? 'president',
            'notifications' => $notifications,
            'notificationsCount' => $notificationsCount,
            'kpis' => $data['kpis'] ?? [],
            /*'recentCases' => \App\Models\CourtCase::with(['chamber:id,name', 'reportingJudge:id,first_name,last_name,email'])
                ->latest('id')
                ->limit(10)
                ->get(),*/
            'recentCases' => $data['tables']['recent_cases'] ?? collect(),
            'alerts' => $this->scopedCourtCases($user)
                ->with(['chamber:id,name'])
                ->where(function ($query) {
                    $query->where(function ($q) {
                        $q->whereNotNull('received_at')->whereNull('distribution_date');
                    })
                    ->orWhere(function ($q) {
                        $q->whereNotNull('distribution_date')->whereNull('reporting_judge_user_id');
                    })
                    ->orWhere(function ($q) {
                        $q->whereNotNull('sent_to_prosecution_at')->whereNull('prosecution_opinion_finalized_at');
                    })
                    ->orWhere(function ($q) {
                        $q->whereNotNull('target_judgment_date')
                            ->whereDate('target_judgment_date', '<', now())
                            ->where('status', '!=', 'closed');
                    });
                })
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);

       // return view('dashboard.index', $dashboardService->build($user, $filters));
    }

    public function summary(Request $request, DashboardService $dashboardService)
    {
        $user = $this->resolveTestUser($request);

        $filters = [
            'year' => $request->input('year'),
            'status' => $request->input('status'),
            'chamber_id' => $request->input('chamber_id'),
            'procedure_type_id' => $request->input('procedure_type_id'),
            'legal_matter_id' => $request->input('legal_matter_id'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'late_only' => (bool) $request->boolean('late_only'),
            'assigned_only' => (bool) $request->boolean('assigned_only'),
        ];

        return response()->json($dashboardService->build($user, $filters));
    }


    /*protected function resolveTestUser(Request $request): object
    {
        $authUser = $request->user();

        if ($authUser) {
            return $authUser->loadMissing(['role', 'chamber']);
        }

        $simulatedRole = $request->input('as_role', 'president');

        return (object) [
            'id' => null,
            'role' => $simulatedRole,
            'role_code' => $simulatedRole,
            'chamber_id' => null,
            'chamber' => null,
            'full_name' => 'Mode simulation',
        ];
    }*/

    protected function resolveTestUser(Request $request): object
    {
        $authUser = Auth::guard('web')->user();

        if ($authUser) {
            return $authUser->loadMissing(['role', 'chamber']);
        }

        abort(401, 'Utilisateur non authentifié.');
    }

    protected function scopedCourtCases($user)
    {
        $role = $user->role_code ?? $user->role?->code;

        $query = \App\Models\CourtCase::query();

        if (in_array($role, ['admin', 'president'])) {
            return $query;
        }

        if ($role === 'chamber_president') {
            return $query->where('chamber_id', $user->chamber_id);
        }

        if ($role === 'judge') {
            return $query->where('reporting_judge_user_id', $user->id);
        }

        if ($role === 'prosecution') {
            return $query->whereNotNull('sent_to_prosecution_at');
        }

        if (in_array($role, ['registry', 'clerk'])) {
            return $query;
        }

        return $query->whereRaw('1 = 0');
    }
}