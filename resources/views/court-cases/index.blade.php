@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h1 class="h3 mb-1">{{ $pageTitle }}</h1>
            <p class="text-muted mb-0">Consultation, filtrage et export des dossiers judiciaires.</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('court-cases.export.excel', request()->query()) }}" class="btn btn-success">
                Export Excel
            </a>
            <a href="{{ route('court-cases.export.pdf', request()->query()) }}" class="btn btn-danger">
                Export PDF
            </a>
            <a href="{{ route('dashboard', request()->query()) }}" class="btn btn-outline-secondary">
                Retour dashboard
            </a>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Filtres</div>
        <div class="card-body">
            <form method="GET" action="{{ route('court-cases.index') }}">
                {{-- Conservation du profil simulé --}}
                @if(request()->filled('as_role'))
                    <input type="hidden" name="as_role" value="{{ request('as_role') }}">
                @endif

                @if(request()->filled('as_user_id'))
                    <input type="hidden" name="as_user_id" value="{{ request('as_user_id') }}">
                @endif

                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label">Année</label>
                        <select name="year" class="form-select">
                            <option value="">Toutes</option>
                            @foreach($filterOptions['years'] as $year)
                                <option value="{{ $year }}" @selected(($filters['year'] ?? '') == $year)>
                                    {{ $year }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Statut</label>
                        <select name="status" class="form-select">
                            <option value="">Tous</option>
                            @php
                                $statusLabels = [
                                    'received' => 'Dossier reçu',
                                    'distributed' => 'Distribué',
                                    'reporting_judge_assigned' => 'Affecté au juge rapporteur',
                                    'instruction_in_progress' => 'Instruction en cours',
                                    'sent_to_prosecution' => 'Transmis au parquet',
                                    'prosecution_opinion_finalized' => 'Avis parquet finalisé',
                                    'hearing_scheduled' => 'Audience fixée',
                                    'decision_rendered' => 'Décision rendue',
                                    'closed' => 'Clôturé',
                                ];
                            @endphp

                            @foreach($filterOptions['statuses'] as $status)
                                @php
                                    $statusValue = $status instanceof \BackedEnum ? $status->value : (string) $status;
                                @endphp

                                <option value="{{ $statusValue }}" @selected(($filters['status'] ?? '') == $statusValue)>
                                    {{ $statusLabels[$statusValue] ?? \Illuminate\Support\Str::headline($statusValue) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Chambre</label>
                        <select name="chamber_id" class="form-select">
                            <option value="">Toutes</option>
                            @foreach($filterOptions['chambers'] as $chamber)
                                <option value="{{ $chamber->id }}" @selected(($filters['chamber_id'] ?? '') == $chamber->id)>
                                    {{ $chamber->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Procédure</label>
                        <select name="procedure_type_id" class="form-select">
                            <option value="">Toutes</option>
                            @foreach($filterOptions['procedureTypes'] as $type)
                                <option value="{{ $type->id }}" @selected(($filters['procedure_type_id'] ?? '') == $type->id)>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Matière</label>
                        <select name="legal_matter_id" class="form-select">
                            <option value="">Toutes</option>
                            @foreach($filterOptions['legalMatters'] as $matter)
                                <option value="{{ $matter->id }}" @selected(($filters['legal_matter_id'] ?? '') == $matter->id)>
                                    {{ $matter->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Du</label>
                        <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Au</label>
                        <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                    </div>

                        <div class="col-md-3">
                        <label class="form-label">Recherche globale</label>
                        <input type="text" name="search" class="form-control"
                            value="{{ request('search') }}"
                            placeholder="N° dossier, objet, partie...">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Demandeur</label>
                        <input type="text" name="claimant" class="form-control"
                            value="{{ request('claimant') }}"
                            placeholder="Nom du demandeur">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Défendeur</label>
                        <input type="text" name="defendant" class="form-control"
                            value="{{ request('defendant') }}"
                            placeholder="Nom du défendeur">
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="late_only" value="1" id="late_only" @checked(!empty($filters['late_only']))>
                            <label class="form-check-label" for="late_only">Retards</label>
                        </div>
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="assigned_only" value="1" id="assigned_only" @checked(!empty($filters['assigned_only']))>
                            <label class="form-check-label" for="assigned_only">Affectés</label>
                        </div>
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="unassigned_only" value="1" id="unassigned_only" @checked(!empty($filters['unassigned_only']))>
                            <label class="form-check-label" for="unassigned_only">Non affectés</label>
                        </div>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Échéance</label>
                        <select name="deadline_status" class="form-select">
                            <option value="">Toutes</option>
                            <option value="overdue" @selected(request('deadline_status') === 'overdue')>En retard</option>
                            <option value="due_soon" @selected(request('deadline_status') === 'due_soon')>Échéance proche</option>
                            <option value="on_track" @selected(request('deadline_status') === 'on_track')>Dans les délais</option>
                            <option value="no_deadline" @selected(request('deadline_status') === 'no_deadline')>Sans échéance</option>
                        </select>
                    </div>

                    <div class="col-md-4 d-flex align-items-end gap-2 flex-wrap">
                        <button type="submit" class="btn btn-primary">
                            Filtrer
                        </button>

                        <a href="{{ route('court-cases.index', array_filter([
                            'as_role' => request('as_role'),
                            'as_user_id' => request('as_user_id'),
                        ])) }}" class="btn btn-outline-secondary">
                            Réinitialiser
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Dossiers</div>

        <div class="card-body table-responsive">
            @php
                function sort_link($label, $column) {
                    $currentSort = request('sort');
                    $currentDirection = request('direction', 'desc');
                    $nextDirection = ($currentSort === $column && $currentDirection === 'asc') ? 'desc' : 'asc';

                    $url = request()->fullUrlWithQuery([
                        'sort' => $column,
                        'direction' => $nextDirection,
                    ]);

                    $icon = '';
                    if ($currentSort === $column) {
                        $icon = $currentDirection === 'asc' ? ' ▲' : ' ▼';
                    }

                    return '<a href="'.$url.'" class="text-decoration-none text-dark fw-semibold">'.$label.$icon.'</a>';
                }
            @endphp
            <table class="table datatable table-hover align-middle">
                <thead>
                    <tr>
                        <th>{!! sort_link('N° dossier', 'case_number') !!}</th>
                        <th>{!! sort_link('Registre', 'registry_number') !!}</th>
                        <th>Objet</th>
                        <th>{!! sort_link('Demandeur', 'claimant') !!}</th>
                        <th>{!! sort_link('Défendeur', 'defendant') !!}</th>
                        <th>Chambre</th>
                        <th>Juge</th>
                        <th>Statut</th>
                        <th>{!! sort_link('Échéance', 'target_judgment_date') !!}</th>
                        <th>Retard</th>
                        <th>{!! sort_link('Reçu le', 'received_at') !!}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $case)
                        <tr>
                            <td>
                                <a href="{{ route('court-cases.show', array_merge(['courtCase' => $case->id], request()->query())) }}">
                                    {{ $case->case_number }}
                                </a>
                            </td>
                            <td>{{ $case->registry_number }}</td>
                            <td>{{ $case->subject }}</td>
                            <td>
                                {{ $case->parties->firstWhere('role', 'claimant')?->person?->display_name ?? '-' }}
                            </td>

                            <td>
                                {{ $case->parties->firstWhere('role', 'defendant')?->person?->display_name ?? '-' }}
                            </td>
                            <td>
                                @php
                                    $matter = strtolower($case->legalMatter->name ?? '');

                                    $matterClass = 'bg-secondary-subtle text-secondary';

                                    if (str_contains($matter, 'pénal') || str_contains($matter, 'penal')) {
                                        $matterClass = 'bg-success-subtle text-success';
                                    } elseif (str_contains($matter, 'social')) {
                                        $matterClass = 'bg-danger-subtle text-danger';
                                    } elseif (str_contains($matter, 'civil')) {
                                        $matterClass = 'bg-primary-subtle text-primary';
                                    } elseif (str_contains($matter, 'commercial')) {
                                        $matterClass = 'bg-warning-subtle text-warning';
                                    } elseif (str_contains($matter, 'administr')) {
                                        $matterClass = 'bg-info-subtle text-info';
                                    }
                                @endphp

                                <span class="badge rounded-pill {{ $matterClass }}">
                                    {{ $case->chamber->name ?? 'Non renseignée' }}
                                </span>
                            </td>
                            <td>
                                {{ $case->reportingJudge->display_name ?? (($case->reportingJudge->first_name ?? '') . ' ' . ($case->reportingJudge->last_name ?? '')) ?: '-' }}
                            </td>
                            <td>
                                @php
                                    $step = $case->current_step ?? 'reception';

                                    $stepClass = match($step) {
                                        'reception' => 'bg-secondary',
                                        'distribution' => 'bg-info',
                                        'instruction' => 'bg-primary',
                                        'prosecution' => 'bg-warning text-dark',
                                        'judgment' => 'bg-success',
                                        'completed' => 'bg-dark',
                                        default => 'bg-secondary',
                                    };
                                @endphp

                                <span class="badge rounded-pill {{ $stepClass }}">
                                    {{ $case->status_label }}
                                </span>
                            </td>
                            <td>{{ optional($case->target_judgment_date)->format('d/m/Y') }}</td>
                             <td>
                                <span class="badge {{ $case->deadline_badge_class }}">
                                    {{ $case->deadline_status_label }}
                                </span>
                            </td>
                            <td>{{ optional($case->received_at)->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($rows instanceof \Illuminate\Pagination\LengthAwarePaginator)

            <div class="cs-pagination-wrapper">

                <div class="text-muted small">
                    Affichage de {{ $rows->firstItem() }}
                    à {{ $rows->lastItem() }}
                    sur {{ $rows->total() }} dossiers
                </div>

                <div class="cs-pagination">
                    {{ $rows->onEachSide(1)->links('pagination::bootstrap-5') }}
                </div>

            </div>

        @endif
    </div>
</div>
@endsection