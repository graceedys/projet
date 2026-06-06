<?php

namespace App\Services;

use App\Models\Chamber;
use App\Models\CourtCase;
use App\Models\LegalMatter;
use App\Models\ProcedureType;
use Illuminate\Database\Eloquent\Builder;

class CourtCaseListService
{
    public function build($user, array $filters = [], bool $paginate = true): array
    {
        $role = $this->resolveRole($user);

        $query = $this->applyFilters(
            CourtCase::query()->with([
                'chamber',
                'procedureType',
                'legalMatter',
                'reportingJudge',
                'parties.person',
            ]),
            $filters,
            $user,
            $role
        );

        $rows = $paginate
            ? $query->paginate(20)->withQueryString()
            : $query->orderByDesc('court_cases.received_at')
                ->orderByDesc('court_cases.id')
                ->get();

        return [
            'pageTitle' => 'Liste filtrée des dossiers',
            'rows' => $rows,
            'filters' => $filters,
            'filterOptions' => [
                'years' => CourtCase::query()
                    ->whereNotNull('court_cases.received_at')
                    ->selectRaw('YEAR(court_cases.received_at) as year')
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
            ],
            'role' => $role,
            'profileRole' => $role,
            'profileMenu' => [
                ['route' => 'dashboard', 'label' => 'Dashboard'],
                ['route' => 'court-cases.index', 'label' => 'Dossiers'],
            ],
        ];
    }

    public function getExportRows($user, array $filters = [])
    {
        $role = $this->resolveRole($user);

        return $this->applyFilters(
            CourtCase::query()->with([
                'chamber',
                'procedureType',
                'legalMatter',
                'reportingJudge',
                'parties.person',
            ]),
            $filters,
            $user,
            $role
        )
            ->orderByDesc('court_cases.received_at')
            ->orderByDesc('court_cases.id')
            ->get()
            ->map(function ($case) {
                return [
                    'Numéro dossier' => $case->case_number,
                    'Numéro registre' => $case->registry_number,
                    'Année' => $case->year,
                    'Objet' => $case->subject,
                    'Chambre' => $case->chamber->name ?? '-',
                    'Procédure' => $case->procedureType->name ?? '-',
                    'Matière' => $case->legalMatter->name ?? '-',
                    'Juge rapporteur' => $case->reportingJudge->full_name
                        ?? $case->reportingJudge->name
                        ?? '-',
                    'Demandeur' => $case->parties
                        ->firstWhere('role', 'claimant')
                        ?->person
                        ?->display_name ?? '-',
                    'Défendeur' => $case->parties
                        ->firstWhere('role', 'defendant')
                        ?->person
                        ?->display_name ?? '-',
                    'Statut' => $case->status_label,
                    'Date réception' => optional($case->received_at)->format('d/m/Y H:i'),
                    'Échéance' => optional($case->target_judgment_date)->format('d/m/Y'),
                    'Décision rendue' => optional($case->decision_rendered_at)->format('d/m/Y'),
                    'Clôture' => optional($case->closed_at)->format('d/m/Y'),
                ];
            });
    }

    protected function applyRoleScope(Builder $query, $user, string $role): Builder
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

        if (in_array($role, ['registry', 'clerk'], true)) {
            return $query;
        }

        return $query->whereRaw('1 = 0');
    }

    protected function applyFilters(Builder $query, array $filters, $user, string $role): Builder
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

                        ->orWhereHas('parties.person', function ($personQuery) use ($term) {
                            $personQuery->where('first_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhere('other_names', 'like', $term)
                                ->orWhere('organization_name', 'like', $term)
                                ->orWhere('email', 'like', $term)
                                ->orWhere('phone', 'like', $term);
                        })

                        ->orWhereHas('reportingJudge', function ($judgeQuery) use ($term) {
                            $judgeQuery->where('first_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhere('email', 'like', $term);
                        })

                        ->orWhereHas('chamber', function ($chamberQuery) use ($term) {
                            $chamberQuery->where('name', 'like', $term);
                        })

                        ->orWhereHas('procedureType', function ($procedureQuery) use ($term) {
                            $procedureQuery->where('name', 'like', $term);
                        })

                        ->orWhereHas('legalMatter', function ($matterQuery) use ($term) {
                            $matterQuery->where('name', 'like', $term);
                        })

                        ->orWhereHas('prosecutor', function ($prosecutorQuery) use ($term) {
                            $prosecutorQuery->where('first_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhere('email', 'like', $term);
                        });
                });
            })

            ->when(!empty($filters['claimant']), function ($q) use ($filters) {
                $term = '%' . trim($filters['claimant']) . '%';

                $q->whereHas('parties', function ($partyQuery) use ($term) {
                    $partyQuery->where('role', 'claimant')
                        ->whereHas('person', function ($personQuery) use ($term) {
                            $personQuery->where('first_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhere('other_names', 'like', $term)
                                ->orWhere('organization_name', 'like', $term)
                                ->orWhere('email', 'like', $term)
                                ->orWhere('phone', 'like', $term);
                        });
                });
            })

            ->when(!empty($filters['defendant']), function ($q) use ($filters) {
                $term = '%' . trim($filters['defendant']) . '%';

                $q->whereHas('parties', function ($partyQuery) use ($term) {
                    $partyQuery->where('role', 'defendant')
                        ->whereHas('person', function ($personQuery) use ($term) {
                            $personQuery->where('first_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhere('other_names', 'like', $term)
                                ->orWhere('organization_name', 'like', $term)
                                ->orWhere('email', 'like', $term)
                                ->orWhere('phone', 'like', $term);
                        });
                });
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

            ->when(!empty($filters['deadline_status']), function ($q) use ($filters) {
                if ($filters['deadline_status'] === 'overdue') {
                    $q->whereNotNull('court_cases.target_judgment_date')
                        ->whereDate('court_cases.target_judgment_date', '<', now()->toDateString())
                        ->whereNull('court_cases.closed_at');
                }

                if ($filters['deadline_status'] === 'due_soon') {
                    $q->whereNotNull('court_cases.target_judgment_date')
                        ->whereDate('court_cases.target_judgment_date', '>=', now()->toDateString())
                        ->whereDate('court_cases.target_judgment_date', '<=', now()->addMonths(6)->toDateString())
                        ->whereNull('court_cases.closed_at');
                }

                if ($filters['deadline_status'] === 'on_track') {
                    $q->whereNotNull('court_cases.target_judgment_date')
                        ->whereDate('court_cases.target_judgment_date', '>', now()->addMonths(6)->toDateString())
                        ->whereNull('court_cases.closed_at');
                }

                if ($filters['deadline_status'] === 'no_deadline') {
                    $q->whereNull('court_cases.target_judgment_date')
                        ->whereNull('court_cases.closed_at');
                }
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

            ->when(!empty($filters['received_only']), function ($q) {
                $q->whereNotNull('court_cases.received_at');
            })

            ->when(!empty($filters['distributed_only']), function ($q) {
                $q->whereNotNull('court_cases.distribution_date');
            })

            ->when(!empty($filters['assigned_only']), function ($q) {
                $q->whereNotNull('court_cases.reporting_judge_user_id');
            })

            ->when(!empty($filters['instruction_only']), function ($q) {
                $q->whereNotNull('court_cases.instruction_started_at');
            })

            ->when(!empty($filters['transmitted_to_prosecution']), function ($q) {
                $q->whereNotNull('court_cases.sent_to_prosecution_at');
            })

            ->when(!empty($filters['pending_opinion']), function ($q) {
                $q->whereNotNull('court_cases.sent_to_prosecution_at')
                ->whereNull('court_cases.prosecution_opinion_finalized_at');
            })

            ->when(!empty($filters['finalized_opinion']), function ($q) {
                $q->whereNotNull('court_cases.prosecution_opinion_finalized_at');
            })

            ->when(!empty($filters['hearing_only']), function ($q) {
                $q->whereNotNull('court_cases.hearing_scheduled_at');
            })

            ->when(!empty($filters['decision_only']), function ($q) {
                $q->whereNotNull('court_cases.decision_rendered_at');
            })

            ->when(!empty($filters['closed_only']), function ($q) {
                $q->whereNotNull('court_cases.closed_at');
            })

            ->when(!empty($filters['workflow_stage']), function ($q) use ($filters) {
                match ($filters['workflow_stage']) {
                    'reception' => $q
                        ->whereNull('court_cases.distribution_date')
                        ->whereNull('court_cases.closed_at'),

                    'distribution' => $q
                        ->whereNotNull('court_cases.distribution_date')
                        ->whereNull('court_cases.reporting_judge_user_id')
                        ->whereNull('court_cases.closed_at'),

                    'instruction' => $q
                        ->whereNotNull('court_cases.reporting_judge_user_id')
                        ->whereNull('court_cases.sent_to_prosecution_at')
                        ->whereNull('court_cases.hearing_date')
                        ->whereNull('court_cases.decision_rendered_at')
                        ->whereNull('court_cases.closed_at'),

                    'prosecution' => $q
                        ->whereNotNull('court_cases.sent_to_prosecution_at')
                        ->whereNull('court_cases.prosecution_opinion_finalized_at')
                        ->whereNull('court_cases.closed_at'),

                    'hearing' => $q
                        ->whereNotNull('court_cases.hearing_date')
                        ->whereNull('court_cases.decision_rendered_at')
                        ->whereNull('court_cases.closed_at'),

                    'decision' => $q
                        ->whereNotNull('court_cases.decision_rendered_at')
                        ->whereNull('court_cases.closed_at'),

                    'closed' => $q
                        ->whereNotNull('court_cases.closed_at'),

                    default => $q,
                };
            });

        $allowedSorts = [
            'case_number',
            'registry_number',
            'received_at',
            'target_judgment_date',
            'status',
            'year',
            'claimant',
            'defendant',
        ];

        $sort = request('sort', 'received_at');
        $direction = request('direction', 'desc');

        if ($sort === 'claimant') {
            $query->leftJoin('case_parties as claimant_cp', function ($join) {
                $join->on('court_cases.id', '=', 'claimant_cp.court_case_id')
                    ->where('claimant_cp.role', '=', 'claimant');
            });

            $query->leftJoin('people as claimant_people', 'claimant_people.id', '=', 'claimant_cp.person_id');

            return $query
                ->select('court_cases.*')
                ->orderBy('claimant_people.organization_name', $direction)
                ->orderByDesc('court_cases.id');
        }

        if ($sort === 'defendant') {
            $query->leftJoin('case_parties as defendant_cp', function ($join) {
                $join->on('court_cases.id', '=', 'defendant_cp.court_case_id')
                    ->where('defendant_cp.role', '=', 'defendant');
            });

            $query->leftJoin('people as defendant_people', 'defendant_people.id', '=', 'defendant_cp.person_id');

            return $query
                ->select('court_cases.*')
                ->orderBy('defendant_people.organization_name', $direction)
                ->orderByDesc('court_cases.id');
        }

        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'received_at';
        }

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        $sortColumns = [
            'case_number' => 'court_cases.case_number',
            'registry_number' => 'court_cases.registry_number',
            'received_at' => 'court_cases.received_at',
            'target_judgment_date' => 'court_cases.target_judgment_date',
            'status' => 'court_cases.status',
            'year' => 'court_cases.year',
        ];

        return $query
            ->orderBy($sortColumns[$sort] ?? 'court_cases.received_at', $direction)
            ->orderByDesc('court_cases.id');
    }

    protected function resolveRole($user): string
    {
        if (!$user) {
            return 'president';
        }

        if (!empty($user->role_code) && is_string($user->role_code)) {
            return $user->role_code;
        }

        if (!empty($user->role)) {
            if (is_string($user->role)) {
                return $user->role;
            }

            if (is_object($user->role) && !empty($user->role->code)) {
                return $user->role->code;
            }
        }

        if (method_exists($user, 'hasRole')) {
            if ($user->hasRole('president')) {
                return 'president';
            }

            if ($user->hasRole('judge')) {
                return 'judge';
            }

            if ($user->hasRole('clerk')) {
                return 'clerk';
            }

            if ($user->hasRole('registry')) {
                return 'registry';
            }
        }

        return 'general';
    }
}
