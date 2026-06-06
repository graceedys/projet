<?php

namespace App\Services;

use App\Models\Chamber;
use App\Models\CourtCase;
use App\Models\LegalMatter;
use App\Models\ProcedureType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function build($user, array $filters = []): array
    {
        $role = $this->resolveRole($user);

        $filterOptions = [
            'years' => CourtCase::query()
                ->whereNotNull('court_cases.received_at')
                ->selectRaw('YEAR(received_at) as year')
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year')
                ->filter()
                ->values(),

            'statuses' => CourtCase::query()
                ->select('status')
                ->distinct()
                ->pluck('status')
                ->filter()
                ->values(),

            'chambers' => Chamber::query()->orderBy('name')->get(['id', 'name']),
            'procedureTypes' => ProcedureType::query()->orderBy('name')->get(['id', 'name']),
            'legalMatters' => LegalMatter::query()->orderBy('name')->get(['id', 'name']),
        ];
        
        $payload = match ($role) {
            'president' => $this->buildPresidentDashboard($user, $filters),

            'chamber_president' => $this->buildPresidentDashboard(
                $user,
                $filters,
                'chamber_president'
            ),
            'judge' => $this->buildJudgeDashboard($user, $filters),
            'registry', 'clerk' => $this->buildClerkDashboard($user, $filters),
            'prosecution' => $this->buildProsecutionDashboard($user, $filters),
            default => $this->buildGeneralDashboard($user, $filters),
        };

        return array_merge($payload, [
            'filters' => $filters,
            'filterOptions' => $filterOptions,
            'profileRole' => $role,
            'profileMenu' => $this->buildProfileMenu($role),
        ]);
    }

    protected function resolveRole($user): string
    {
        if (!$user) {
            return 'general';
        }

        $role = $user->role_code
            ?? $user->role?->code
            ?? null;

        return match ($role) {
            'admin' => 'president',
            'president' => 'president',
            'chamber_president' => 'chamber_president',
            'judge' => 'judge',
            'registry', 'clerk' => 'clerk',
            'prosecution' => 'prosecution',
            default => 'general',
        };
    }

    protected function buildProfileMenu(string $role): array
    {
        return [
            ['route' => 'dashboard', 'label' => 'Dashboard'],
            ['route' => 'court-cases.index', 'label' => 'Dossiers'],
        ];
    }

    protected function baseQuery(): Builder
    {
        return CourtCase::query()->with([
            'chamber',
            'procedureType',
            'legalMatter',
            'reportingJudge',
            'prosecutor',
        ]);
    }

    protected function applyRoleScope(Builder $query, ?object $user, ?string $role): Builder
    {
        if (in_array($role, ['admin', 'president'], true)) {
            return $query;
        }

        if ($role === 'chamber_president' && $user && !empty($user->chamber_id)) {
            return $query->where('court_cases.chamber_id', $user->chamber_id);
        }

        if ($role === 'judge' && $user && !empty($user->id)) {
            return $query->where('court_cases.reporting_judge_user_id', $user->id);
        }

        if ($role === 'prosecution') {
            return $query->whereNotNull('court_cases.sent_to_prosecution_at');
        }

        // Le greffe voit le flux opérationnel global.
        if (in_array($role, ['registry', 'clerk'], true)) {
            return $query;
        }

        return $query->whereRaw('1 = 0');
    }

    protected function applyFilters(Builder $query, array $filters, ?object $user = null, ?string $role = null): Builder
    {
        $query = $this->applyRoleScope($query, $user, $role);

        $query
            ->when(!empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . trim($filters['search']) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('court_cases.case_number', 'like', $term)
                        ->orWhere('court_cases.registry_number', 'like', $term)
                        ->orWhere('court_cases.subject', 'like', $term)
                        ->orWhere('court_cases.source_court_name', 'like', $term)
                        ->orWhereHas('chamber', function ($chamberQuery) use ($term) {
                            $chamberQuery->where('name', 'like', $term);
                        })
                        ->orWhereHas('procedureType', function ($procedureQuery) use ($term) {
                            $procedureQuery->where('name', 'like', $term);
                        })

                        ->orWhereHas('legalMatter', function ($matterQuery) use ($term) {
                            $matterQuery->where('name', 'like', $term);
                        })

                        ->orWhereHas('parties.person', function ($personQuery) use ($term) {
                            $personQuery->where('first_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhere('organization_name', 'like', $term);
                        });

                });

            })

            ->when(!empty($filters['deadline_status']), function ($q) use ($filters) {

                if ($filters['deadline_status'] === 'overdue') {
                    $q->whereNotNull('court_cases.target_judgment_date')
                    ->whereDate('court_cases.target_judgment_date', '<', now())
                    ->whereNull('court_cases.closed_at');
                }

                if ($filters['deadline_status'] === 'due_soon') {
                    $q->whereNotNull('court_cases.target_judgment_date')
                    ->whereBetween('court_cases.target_judgment_date', [
                        now()->toDateString(),
                        now()->addMonths(6)->toDateString()
                    ])
                    ->whereNull('court_cases.closed_at');
                }

                if ($filters['deadline_status'] === 'on_track') {
                    $q->whereNotNull('court_cases.target_judgment_date')
                    ->whereDate('court_cases.target_judgment_date', '>', now()->addMonths(6))
                    ->whereNull('court_cases.closed_at');
                }

            })

            ->when(!empty($filters['year']), function ($q) use ($filters) {
                $q->whereYear('court_cases.received_at', $filters['year']);
            })
            ->when(!empty($filters['status']), function ($q) use ($filters) {
                $q->where('court_cases.status', $filters['status']);
            })
            ->when(!empty($filters['chamber_id']), function ($q) use ($filters) {
                $q->where('court_cases.chamber_id', $filters['chamber_id']);
            })
            ->when(!empty($filters['procedure_type_id']), function ($q) use ($filters) {
                $q->where('court_cases.procedure_type_id', $filters['procedure_type_id']);
            })
            ->when(!empty($filters['legal_matter_id']), function ($q) use ($filters) {
                $q->where('court_cases.legal_matter_id', $filters['legal_matter_id']);
            })
            ->when(!empty($filters['date_from']), function ($q) use ($filters) {
                $q->whereDate('court_cases.received_at', '>=', $filters['date_from']);
            })
            ->when(!empty($filters['date_to']), function ($q) use ($filters) {
                $q->whereDate('court_cases.received_at', '<=', $filters['date_to']);
            })
            ->when(!empty($filters['late_only']), function ($q) {
                $q->whereNull('court_cases.decision_rendered_at')
                  ->whereNotNull('court_cases.target_judgment_date')
                  ->whereDate('court_cases.target_judgment_date', '<', now()->toDateString());
            })
            ->when(!empty($filters['assigned_only']), function ($q) {
                $q->whereNotNull('court_cases.reporting_judge_user_id');
            })
        
        ->when(!empty($filters['unassigned_only']), function ($q) {
                $q->whereNull('court_cases.reporting_judge_user_id');
            })

            ->when(!empty($filters['pending_opinion']), function ($q) {
                $q->whereNotNull('court_cases.sent_to_prosecution_at')
                ->whereNull('court_cases.prosecution_opinion_finalized_at');
            })

            ->when(!empty($filters['finalized_opinion']), function ($q) {
                $q->whereNotNull('court_cases.prosecution_opinion_finalized_at');
            })

            ->when(!empty($filters['returned_registry']), function ($q) {
                $q->whereNotNull('court_cases.returned_to_registry_at');
            })

            ->when(!empty($filters['received_only']), function ($q) {
                $q->whereNotNull('court_cases.received_at');
            })

            ->when(!empty($filters['distributed_only']), function ($q) {
                $q->whereNotNull('court_cases.distribution_date');
            })

            ->when(!empty($filters['instruction_only']), function ($q) {
                $q->whereNotNull('court_cases.reporting_judge_user_id');
            })

            ->when(!empty($filters['transmitted_to_prosecution']), function ($q) {
                $q->whereNotNull('court_cases.sent_to_prosecution_at');
            })

            ->when(!empty($filters['hearing_only']), function ($q) {
                $q->whereNotNull('court_cases.hearing_date');
            })

            ->when(!empty($filters['decision_only']), function ($q) {
                $q->whereNotNull('court_cases.decision_rendered_at');
            })

            ->when(!empty($filters['closed_only']), function ($q) {
                $q->whereNotNull('court_cases.closed_at');
            });

        return $query;
    }



    protected function scopedQuery($user, array $filters, string $role): Builder
    {
        return $this->applyFilters($this->baseQuery(), $filters, $user, $role);
    }

    protected function buildPresidentDashboard($user, array $filters, string $role = 'president'): array
    {
        $query = $this->scopedQuery($user, $filters, $role);

        $kpis = [

            [
                'title' => 'Réception',
                'value' => (clone $query)
                    ->whereNull('court_cases.distribution_date')
                    ->whereNull('court_cases.closed_at')
                    ->count(),
                'url' => route('court-cases.index', array_merge(request()->query(), ['workflow_stage' => 'reception'])),
            ],

            [
                'title' => 'Distribution',
                'value' => (clone $query)
                    ->whereNotNull('court_cases.distribution_date')
                    ->whereNull('court_cases.reporting_judge_user_id')
                    ->whereNull('court_cases.closed_at')
                    ->count(),
                'url' => route('court-cases.index', array_merge(request()->query(), ['workflow_stage' => 'distribution'])),
            ],

            [
                'title' => 'Instruction',
                'value' => (clone $query)
                    ->whereNotNull('court_cases.reporting_judge_user_id')
                    ->whereNull('court_cases.sent_to_prosecution_at')
                    ->whereNull('court_cases.hearing_date')
                    ->whereNull('court_cases.decision_rendered_at')
                    ->whereNull('court_cases.closed_at')
                    ->count(),
                'url' => route('court-cases.index', array_merge(request()->query(), ['workflow_stage' => 'instruction'])),
            ],

            [
                'title' => 'Parquet',
                'value' => (clone $query)
                    ->whereNotNull('court_cases.sent_to_prosecution_at')
                    ->whereNull('court_cases.prosecution_opinion_finalized_at')
                    ->whereNull('court_cases.closed_at')
                    ->count(),
                'url' => route('court-cases.index', array_merge(request()->query(), ['workflow_stage' => 'prosecution'])),
            ],

            [
                'title' => 'Audience',
                'value' => (clone $query)
                    ->whereNotNull('court_cases.hearing_date')
                    ->whereNull('court_cases.decision_rendered_at')
                    ->whereNull('court_cases.closed_at')
                    ->count(),
                'url' => route('court-cases.index', array_merge(request()->query(), ['workflow_stage' => 'hearing'])),
            ],

            [
                'title' => 'Décision rendue',
                'value' => (clone $query)
                    ->whereNotNull('court_cases.decision_rendered_at')
                    ->whereNull('court_cases.closed_at')
                    ->count(),
                'url' => route('court-cases.index', array_merge(request()->query(), ['workflow_stage' => 'decision'])),
            ],

            [
                'title' => 'Clôturés',
                'value' => (clone $query)
                    ->whereNotNull('court_cases.closed_at')
                    ->count(),
                'url' => route('court-cases.index', array_merge(request()->query(), ['workflow_stage' => 'closed'])),
            ],
        ];

        $alerts = $this->computeAlerts(clone $query);

        $casesByStatus = $this->labelizeArrayKeys(
            (clone $query)
                ->selectRaw('court_cases.status as status, COUNT(*) as total')
                ->groupBy('court_cases.status')
                ->pluck('total', 'status')
                ->toArray()
        );

        $casesByChamber = (clone $query)
            ->leftJoin('chambers', 'court_cases.chamber_id', '=', 'chambers.id')
            ->selectRaw('COALESCE(chambers.name, "Non définie") as label, COUNT(*) as total')
            ->groupBy('label')
            ->pluck('total', 'label')
            ->toArray();

        $monthlyReceived = $this->monthlySeries($this->scopedQuery($user, $filters, $role), 'received_at');
        $monthlyDecisions = $this->monthlySeries($this->scopedQuery($user, $filters, $role), 'decision_rendered_at');

       $topJudges = (clone $query)
        ->leftJoin('users', 'court_cases.reporting_judge_user_id', '=', 'users.id')
        ->selectRaw("
            COALESCE(
                NULLIF(CONCAT(users.first_name, ' ', users.last_name), ' '),
                users.email,
                'Non affecté'
            ) as label,
            COUNT(*) as total
        ")
        ->groupBy('label')
        ->orderByDesc('total')
        ->limit(10)
        ->pluck('total', 'label')
        ->toArray();

        $recentCases = $this->scopedQuery($user, $filters, $role)
            ->orderByDesc('court_cases.received_at')->orderByDesc('court_cases.id')
            ->limit(15)
            ->get();

        return [
            'role' => $role,
            'pageTitle' => $role === 'chamber_president'
                ? 'Cockpit Président de chambre'
                : 'Cockpit Président',
            'kpis' => $kpis,
            'alerts' => $alerts,
            'charts' => [
                'cases_by_status' => $casesByStatus,
                'cases_by_chamber' => $casesByChamber,
                'monthly_received' => $monthlyReceived,
                'monthly_decisions' => $monthlyDecisions,
                'top_judges' => $topJudges,

                'top_lawyers' => $this->scopedQuery($user, $filters, $role)
                ->leftJoin('users', 'court_cases.prosecutor_user_id', '=', 'users.id')
                ->selectRaw("
                    COALESCE(
                        NULLIF(CONCAT(users.first_name, ' ', users.last_name), ' '),
                        users.email,
                        'Non affecté'
                    ) as label,
                    COUNT(*) as total
                ")
                ->groupBy('label')
                ->orderByDesc('total')
                ->limit(10)
                ->pluck('total', 'label')
                ->toArray(),

            ],
            'tables' => [
                'recent_cases' => $recentCases,
            ],
        ];
    }

    protected function buildJudgeDashboard($user, array $filters): array
    {
        $role = 'judge';
        $query = $this->scopedQuery($user, $filters, $role);

        $assignedCases = (clone $query)->count();
        $pendingReport = (clone $query)->whereNull('court_cases.report_finalized_at')->count();

        $lateCases = (clone $query)
            ->whereNull('court_cases.decision_rendered_at')
            ->whereNotNull('court_cases.target_judgment_date')
            ->whereDate('court_cases.target_judgment_date', '<', now()->toDateString())
            ->count();

        $dueSoon = (clone $query)
            ->whereNull('court_cases.decision_rendered_at')
            ->whereNotNull('court_cases.target_judgment_date')
            ->whereBetween('court_cases.target_judgment_date', [
                now()->toDateString(),
                now()->addDays(15)->toDateString()
            ])
            ->count();

        $decisionsRendered = (clone $query)
            ->whereNotNull('court_cases.decision_rendered_at')
            ->count();

        $avgProcessingDays = (clone $query)
            ->whereNotNull('court_cases.received_at')
            ->whereNotNull('court_cases.decision_rendered_at')
            ->selectRaw('AVG(DATEDIFF(court_cases.decision_rendered_at, court_cases.received_at)) as avg_days')
            ->value('avg_days');

        $alerts = [
            [
                'title' => 'Dossiers en retard',
                'value' => $lateCases,
                'level' => $lateCases > 0 ? 'danger' : 'success',
                'icon' => 'bi-exclamation-triangle',
                'description' => 'Dossiers dépassant leur échéance sans décision rendue.',
                'url' => route('court-cases.index', array_merge(request()->query(), ['late_only' => 1])),
            ],
            [
                'title' => 'Échéances à 15 jours',
                'value' => $dueSoon,
                'level' => $dueSoon > 0 ? 'warning' : 'success',
                'icon' => 'bi-clock',
                'description' => 'Dossiers à traiter rapidement.',
                'url' => route('court-cases.index', array_merge(request()->query(), ['deadline_status' => 'due_soon'])),
            ],
        ];

        $casesByStatus = $this->labelizeArrayKeys(
            (clone $query)
                ->selectRaw('court_cases.status as status, COUNT(*) as total')
                ->groupBy('court_cases.status')
                ->pluck('total', 'status')
                ->toArray()
        );

        $monthlyAssigned = $this->monthlySeries(
            $this->scopedQuery($user, $filters, $role),
            'reporting_judge_assigned_at'
        );

        $myCases = $this->scopedQuery($user, $filters, $role)
            ->orderByRaw('CASE WHEN court_cases.target_judgment_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('court_cases.target_judgment_date')
            ->orderByDesc('court_cases.id')
            ->limit(15)
            ->get();

        return [
            'role' => 'judge',
            'pageTitle' => 'Cockpit Juge rapporteur',
            'kpis' => [
                [
                    'title' => 'Mes dossiers',
                    'value' => $assignedCases,
                    'url' => route('court-cases.index', request()->query()),
                ],
                [
                    'title' => 'Rapports en attente',
                    'value' => $pendingReport,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['assigned_only' => 1])),
                ],
                [
                    'title' => 'Retards',
                    'value' => $lateCases,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['late_only' => 1])),
                ],
                [
                    'title' => 'Échéances proches',
                    'value' => $dueSoon,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['deadline_status' => 'due_soon'])),
                ],
                [
                    'title' => 'Décisions rendues',
                    'value' => $decisionsRendered,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['decision_only' => 1])),
                ],
                [
                    'title' => 'Délai moyen',
                    'value' => round((float) $avgProcessingDays, 1),
                    'url' => route('court-cases.index', request()->query()),
                ],
            ],
            'alerts' => $alerts,
            'charts' => [
                'cases_by_status' => $casesByStatus,
                'monthly_assigned' => $monthlyAssigned,
            ],
            'tables' => [
                'my_cases' => $myCases,
                'recent_cases' => $myCases,
            ],
        ];
    }

    protected function buildClerkDashboard($user, array $filters): array
    {
        $role = 'clerk';
        $query = $this->scopedQuery($user, $filters, $role);

        $receivedCases = (clone $query)->whereNotNull('court_cases.received_at')->count();
        $unassignedCases = (clone $query)->whereNull('court_cases.reporting_judge_user_id')->count();
        $returnedToRegistry = (clone $query)->whereNotNull('court_cases.returned_to_registry_at')->count();
        $closedCases = (clone $query)->whereNotNull('court_cases.closed_at')->count();

        $alerts = [
            [
                'title' => 'Dossiers non affectés',
                'value' => $unassignedCases,
                'level' => $unassignedCases > 0 ? 'warning' : 'success',
                'icon' => 'bi-inbox',
                'description' => 'Dossiers reçus en attente de distribution.',
                'url' => route('court-cases.index', array_merge(request()->query(), ['unassigned_only' => 1])),
            ],
            [
                'title' => 'Retours au greffe',
                'value' => $returnedToRegistry,
                'level' => $returnedToRegistry > 0 ? 'info' : 'success',
                'icon' => 'bi-arrow-return-left',
                'description' => 'Dossiers revenus au greffe pour suite.',
                'url' => route('court-cases.index', array_merge(request()->query(), ['returned_registry' => 1])),
            ],
        ];

        $casesByStatus = $this->labelizeArrayKeys(
            $this->scopedQuery($user, $filters, $role)
                ->selectRaw('court_cases.status as status, COUNT(*) as total')
                ->groupBy('court_cases.status')
                ->pluck('total', 'status')
                ->toArray()
        );

        $casesByChamber = $this->scopedQuery($user, $filters, $role)
            ->leftJoin('chambers', 'court_cases.chamber_id', '=', 'chambers.id')
            ->selectRaw('COALESCE(chambers.name, "Non définie") as label, COUNT(*) as total')
            ->groupBy('label')
            ->pluck('total', 'label')
            ->toArray();

        $monthlyReceived = $this->monthlySeries($this->scopedQuery($user, $filters, $role), 'received_at');
        $monthlyReturned = $this->monthlySeries($this->scopedQuery($user, $filters, $role), 'returned_to_registry_at');
        $monthlyClosed = $this->monthlySeries($this->scopedQuery($user, $filters, $role), 'closed_at');

        $latestRegistryCases = $this->scopedQuery($user, $filters, $role)
            ->orderByDesc('court_cases.received_at')
            ->orderByDesc('court_cases.id')
            ->limit(15)
            ->get();

        return [
            'role' => 'clerk',
            'pageTitle' => 'Cockpit Greffe',
            'kpis' => [
                [
                    'title' => 'Dossiers reçus',
                    'value' => $receivedCases,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['received_only' => 1])),
                ],
                [
                    'title' => 'Non affectés',
                    'value' => $unassignedCases,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['unassigned_only' => 1])),
                ],
                [
                    'title' => 'Retours greffe',
                    'value' => $returnedToRegistry,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['returned_registry' => 1])),
                ],
                [
                    'title' => 'Clôturés',
                    'value' => $closedCases,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['closed_only' => 1])),
                ],
            ],
            'alerts' => $alerts,
            'charts' => [
                'cases_by_status' => $casesByStatus,
                'cases_by_chamber' => $casesByChamber,
                'monthly_received' => $monthlyReceived,
                'monthly_returned' => $monthlyReturned,
                'monthly_closed' => $monthlyClosed,
            ],
            'tables' => [
                'latest_registry_cases' => $latestRegistryCases,
                'recent_cases' => $latestRegistryCases,
            ],
        ];
    }

    protected function buildProsecutionDashboard($user, array $filters): array
    {
        $role = 'prosecution';
        $query = $this->scopedQuery($user, $filters, $role);

        $transmitted = (clone $query)
            ->whereNotNull('court_cases.sent_to_prosecution_at')
            ->count();

        $pendingOpinion = (clone $query)
            ->whereNotNull('court_cases.sent_to_prosecution_at')
            ->whereNull('court_cases.prosecution_opinion_finalized_at')
            ->count();

        $finalizedOpinion = (clone $query)
            ->whereNotNull('court_cases.prosecution_opinion_finalized_at')
            ->count();

        $returnedToRegistry = (clone $query)
            ->whereNotNull('court_cases.returned_to_registry_at')
            ->count();

        $alerts = [
            [
                'title' => 'Avis du parquet en attente',
                'value' => $pendingOpinion,
                'level' => $pendingOpinion > 0 ? 'warning' : 'success',
                'icon' => 'bi-hourglass-split',
                'description' => 'Dossiers transmis au parquet sans avis finalisé.',
                'url' => route('court-cases.index', array_merge(request()->query(), ['pending_opinion' => 1])),
            ],
            [
                'title' => 'Retours au greffe',
                'value' => $returnedToRegistry,
                'level' => $returnedToRegistry > 0 ? 'info' : 'success',
                'icon' => 'bi-arrow-return-left',
                'description' => 'Dossiers retournés au greffe après avis.',
                'url' => route('court-cases.index', array_merge(request()->query(), ['returned_registry' => 1])),
            ],
        ];

        $casesByStatus = $this->labelizeArrayKeys(
            (clone $query)
                ->selectRaw('court_cases.status as status, COUNT(*) as total')
                ->groupBy('court_cases.status')
                ->pluck('total', 'status')
                ->toArray()
        );

        $monthlyReceived = $this->monthlySeries(
            $this->scopedQuery($user, $filters, $role)
                ->whereNotNull('court_cases.sent_to_prosecution_at'),
            'sent_to_prosecution_at'
        );

        $latestCases = $this->scopedQuery($user, $filters, $role)
            ->whereNotNull('court_cases.sent_to_prosecution_at')
            ->orderByDesc('court_cases.sent_to_prosecution_at')
            ->orderByDesc('court_cases.id')
            ->limit(15)
            ->get();

        return [
            'role' => 'prosecution',
            'pageTitle' => 'Cockpit Parquet général',
            'kpis' => [
                [
                    'title' => 'Transmis parquet',
                    'value' => $transmitted,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['transmitted_to_prosecution' => 1])),
                ],
                [
                    'title' => 'Avis en attente',
                    'value' => $pendingOpinion,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['pending_opinion' => 1])),
                ],
                [
                    'title' => 'Avis finalisés',
                    'value' => $finalizedOpinion,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['finalized_opinion' => 1])),
                ],
                [
                    'title' => 'Retours greffe',
                    'value' => $returnedToRegistry,
                    'url' => route('court-cases.index', array_merge(request()->query(), ['returned_registry' => 1])),
                ],
            ],
            'alerts' => $alerts,
            'charts' => [
                'cases_by_status' => $casesByStatus,
                'monthly_received' => $monthlyReceived,
            ],
            'tables' => [
                'latest_prosecution_cases' => $latestCases,
                'recent_cases' => $latestCases,
            ],
        ];
    }

    protected function buildGeneralDashboard($user, array $filters): array
    {
        $query = $this->applyFilters($this->baseQuery(), $filters, $user, 'general');

        return [
            'role' => 'general',
            'pageTitle' => 'Dashboard général',
            'kpis' => $this->computeKpis($query),
            'alerts' => $this->computeAlerts($query),
            'charts' => [
                'cases_by_status' => (clone $query)
                    ->selectRaw('court_cases.status as status, COUNT(*) as total')
                    ->groupBy('court_cases.status')
                    ->pluck('total', 'status')
                    ->toArray(),
                'monthly_received' => $this->monthlySeries(clone $query, 'received_at'),
            ],
            'tables' => [
                'recent_cases' => (clone $query)->orderByDesc('court_cases.received_at')->orderByDesc('court_cases.id')->take(10)->get(),
            ],
        ];
    }

    protected function computeKpis(Builder $query): array
    {
        $totalCases = (clone $query)->count();
        $openCases = (clone $query)->whereNull('court_cases.closed_at')->count();
        $closedCases = (clone $query)->whereNotNull('court_cases.closed_at')->count();
        $lateCases = (clone $query)
            ->whereNull('court_cases.decision_rendered_at')
            ->whereNotNull('court_cases.target_judgment_date')
            ->whereDate('court_cases.target_judgment_date', '<', now()->toDateString())
            ->count();

        $avgProcessingDays = (clone $query)
            ->whereNotNull('court_cases.received_at')
            ->whereNotNull('court_cases.decision_rendered_at')
            ->selectRaw('AVG(DATEDIFF(court_cases.decision_rendered_at, court_cases.received_at)) as avg_days')
            ->value('avg_days');

        return [
            'total_cases' => $totalCases,
            'open_cases' => $openCases,
            'closed_cases' => $closedCases,
            'late_cases' => $lateCases,
            'avg_processing_days' => round((float) $avgProcessingDays, 1),
        ];
    }

    protected function computeAlerts(Builder $query): array
    {
        $lateCases = (clone $query)
            ->whereNull('court_cases.decision_rendered_at')
            ->whereNotNull('court_cases.target_judgment_date')
            ->whereDate('court_cases.target_judgment_date', '<', now()->toDateString())
            ->count();

        $dueSoon = (clone $query)
            ->whereNull('court_cases.decision_rendered_at')
            ->whereNotNull('court_cases.target_judgment_date')
            ->whereBetween('court_cases.target_judgment_date', [now()->toDateString(), now()->addDays(7)->toDateString()])
            ->count();

        $unassigned = (clone $query)->whereNull('court_cases.reporting_judge_user_id')->count();

        return [
            [
                'title' => 'Dossiers en retard',
                'value' => $lateCases,
                'level' => $lateCases > 0 ? 'danger' : 'success',
                'icon' => 'bi-exclamation-octagon',
                'description' => 'Dossiers au-delà de l’échéance prévue.',
                'url' => route('court-cases.index', array_merge(request()->query(), ['late_only' => 1])),
            ],
            [
                'title' => 'Échéances sous 7 jours',
                'value' => $dueSoon,
                'level' => $dueSoon > 0 ? 'warning' : 'success',
                'icon' => 'bi-alarm',
                'description' => 'Dossiers à suivre immédiatement.',
                'url' => route('court-cases.index', request()->query()),
            ],
            [
                'title' => 'Dossiers non affectés',
                'value' => $unassigned,
                'level' => $unassigned > 0 ? 'info' : 'success',
                'icon' => 'bi-person-x',
                'description' => 'Dossiers sans juge rapporteur assigné.',
                'url' => route('court-cases.index', array_merge(request()->query(), ['unassigned_only' => 1])),
            ],
        ];
    }

    protected function monthlySeries(Builder $query, string $column, int $months = 12): array
    {
        $start = now()->copy()->subMonths($months - 1)->startOfMonth();
        $qualifiedColumn = str_contains($column, '.') ? $column : 'court_cases.' . $column;

        $rows = (clone $query)
            ->selectRaw("DATE_FORMAT($qualifiedColumn, '%Y-%m') as month, COUNT(*) as total")
            ->whereNotNull($qualifiedColumn)
            ->whereDate($qualifiedColumn, '>=', $start->toDateString())
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month')
            ->toArray();

        $series = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $start->copy()->addMonths($i)->format('Y-m');
            $series[$month] = $rows[$month] ?? 0;
        }

        return $series;
    }

    protected function labelizeArrayKeys(array $data): array
    {
        $labels = [
            'received' => 'Réceptionné',
            'distributed' => 'Distribué',
            'reporting_judge_assigned' => 'Juge rapporteur affecté',
            'instruction_in_progress' => 'Instruction en cours',
            'sent_to_prosecution' => 'Transmis au parquet',
            'prosecution_opinion_in_progress' => 'Avis parquet en cours',
            'prosecution_opinion_finalized' => 'Avis parquet finalisé',
            'hearing_scheduled' => 'Audience programmée',
            'under_deliberation' => 'En délibéré',
            'decision_rendered' => 'Décision rendue',
            'decision_signing' => 'Signature décision',
            'closed' => 'Clôturé',
        ];

        $result = [];

        foreach ($data as $key => $value) {
            $result[$labels[$key] ?? $key] = $value;
        }

        return $result;
    }

    protected function translateKpis(array $kpis): array
    {
        $labels = [
            'total_cases' => 'Total dossiers',
            'open_cases' => 'Dossiers ouverts',
            'closed_cases' => 'Dossiers clôturés',
            'late_cases' => 'Dossiers en retard',
            'avg_processing_days' => 'Délai moyen de traitement',
            'received_cases' => 'Dossiers reçus',
            'unassigned_cases' => 'Dossiers non affectés',
            'returned_to_registry' => 'Retours au greffe',
            'assigned_cases' => 'Dossiers affectés',
            'pending_report' => 'Rapports en attente',
            'due_soon' => 'Échéances proches',
            'transmitted_to_prosecution' => 'Transmis au parquet',
            'pending_opinion' => 'Avis en attente',
            'finalized_opinion' => 'Avis finalisés',
        ];

        $translated = [];

        foreach ($kpis as $key => $value) {
            $translated[$labels[$key] ?? $key] = $value;
        }

        return $translated;
    }
}