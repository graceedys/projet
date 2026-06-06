<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chamber;
use App\Models\CourtCase;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClerkWorkflowFormController extends Controller
{
    protected function data(Request $request, CourtCase $courtCase): array
    {
        $actor = $this->actor($request);

        return [
            'case' => $courtCase->load([
                'chamber',
                'procedureType',
                'legalMatter',
                'reportingJudge.role',
                'prosecutor.role',
                'parties.person',
            ]),
            'actor' => $actor,
            'profileRole' => $actor->role?->code ?? $actor->role_code ?? 'registry',
            'chambers' => Chamber::orderBy('name')->get(),
            'judges' => User::with(['role', 'chamber'])
                ->withRoleCode('judge')
                ->where('is_active', true)
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(),
            'prosecutors' => User::with(['role', 'chamber'])
                ->withRoleCode('prosecution')
                ->where('is_active', true)
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(),
        ];
    }

    protected function actor(Request $request): User
    {
        $user = Auth::guard('web')->user();

        if (!$user) {
            abort(401, 'Utilisateur non authentifié.');
        }

        return $user->loadMissing(['role', 'chamber']);
    }

    public function reception(Request $request, CourtCase $courtCase)
    {
        return view('court-cases.workflow.reception', $this->data($request, $courtCase));
    }

    public function distribution(Request $request, CourtCase $courtCase)
    {
        $data = $this->data($request, $courtCase);

        $chamberId = old('chamber_id', $courtCase->chamber_id);

        $judgeLoad = User::query()
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->leftJoin('court_cases', function ($join) {
                $join->on('users.id', '=', 'court_cases.reporting_judge_user_id')
                    ->where(function ($q) {
                        $q->whereNull('court_cases.closed_at')
                          ->orWhere('court_cases.status', '!=', 'closed');
                    });
            })
            ->where('roles.code', 'judge')
            ->where('users.is_active', 1)
            ->when($chamberId, function ($q) use ($chamberId) {
                $q->where('users.chamber_id', $chamberId);
            })
            ->select(
                'users.id',
                'users.first_name',
                'users.last_name',
                'users.email',
                'users.chamber_id',
                DB::raw('COUNT(court_cases.id) as active_cases'),
                DB::raw("
                    SUM(
                        CASE
                            WHEN court_cases.target_judgment_date IS NOT NULL
                            AND court_cases.target_judgment_date < CURDATE()
                            AND (court_cases.status IS NULL OR court_cases.status != 'closed')
                            THEN 1
                            ELSE 0
                        END
                    ) as overdue_cases
                ")
            )
            ->groupBy(
                'users.id',
                'users.first_name',
                'users.last_name',
                'users.email',
                'users.chamber_id'
            )
            ->orderBy('overdue_cases')
            ->orderBy('active_cases')
            ->orderBy('users.first_name')
            ->get();

        $suggestedJudge = $judgeLoad->first();

        $data['judges'] = $judgeLoad;
        $data['judgeLoad'] = $judgeLoad;
        $data['suggestedJudge'] = $suggestedJudge;

        return view('court-cases.workflow.distribution', $data);
    }

    public function instruction(Request $request, CourtCase $courtCase)
    {
        return view('court-cases.workflow.instruction', $this->data($request, $courtCase));
    }

    public function prosecution(Request $request, CourtCase $courtCase)
    {
        return view('court-cases.workflow.prosecution', $this->data($request, $courtCase));
    }

    public function judgment(Request $request, CourtCase $courtCase)
    {
        return view('court-cases.workflow.judgment', $this->data($request, $courtCase));
    }
}