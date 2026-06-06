@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">{{ $pageTitle }}</h1>
            <p class="text-muted mb-0">Suivi des dossiers, délais, affectations et décisions.</p>
        </div>

        @if(in_array(auth()->user()?->role_code, ['president','registry','clerk']))
            <a href="{{ route('court-cases.create') }}"
            class="btn btn-primary">
                Nouveau dossier
            </a>
        @endif

        @if(auth()->user()?->role_code === 'president')
            <a href="{{ route('audit.index') }}"
            class="btn btn-dark">
                Journal d’activité
            </a>
        @endif
    </div>

    <div class="card shadow-sm border-0 mb-4">
    <div class="card-body">

        <form method="GET" action="{{ route('dashboard') }}">

            @if(request()->filled('as_role'))
                <input type="hidden"
                       name="as_role"
                       value="{{ request('as_role') }}">
            @endif

            <div class="row g-3">

                {{-- Recherche globale --}}
                <div class="col-md-4">
                    <label class="form-label">
                        Recherche globale
                    </label>

                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Dossier, partie, juge..."
                           value="{{ request('search') }}">
                </div>

                {{-- Année --}}
                <div class="col-md-2">
                    <label class="form-label">
                        Année
                    </label>

                    <select name="year" class="form-select">

                        <option value="">
                            Toutes
                        </option>

                        @for($y = now()->year; $y >= 2015; $y--)
                            <option value="{{ $y }}"
                                    @selected(request('year') == $y)>
                                {{ $y }}
                            </option>
                        @endfor

                    </select>
                </div>

                {{-- Matière --}}
                <div class="col-md-3">
                    <label class="form-label">
                        Matière
                    </label>

                    <select name="legal_matter_id" class="form-select">

                        <option value="">
                            Toutes
                        </option>

                        @foreach($legalMatters ?? [] as $matter)

                            <option value="{{ $matter->id }}"
                                    @selected(request('legal_matter_id') == $matter->id)>

                                {{ $matter->name }}

                            </option>

                        @endforeach

                    </select>
                </div>

                {{-- Échéance --}}
                <div class="col-md-3">
                    <label class="form-label">
                        Échéance
                    </label>

                    <select name="deadline_status" class="form-select">

                        <option value="">
                            Toutes
                        </option>

                        <option value="overdue"
                                @selected(request('deadline_status') === 'overdue')>
                            En retard
                        </option>

                        <option value="due_soon"
                                @selected(request('deadline_status') === 'due_soon')>
                            Échéance proche
                        </option>

                        <option value="on_track"
                                @selected(request('deadline_status') === 'on_track')>
                            Dans les délais
                        </option>

                    </select>
                </div>

                <div class="col-12 d-flex gap-2">

                    <button class="btn btn-primary">
                        Filtrer
                    </button>

                    <a href="{{ route('dashboard', request()->only('as_role')) }}"
                       class="btn btn-outline-secondary">
                        Réinitialiser
                    </a>

                </div>

            </div>

        </form>

    </div>
</div>

    @include('dashboard.partials.kpi-cards')

    <div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">
        Filtres intelligents
    </div>

    <div class="card-body d-flex flex-wrap gap-2">
        <a href="{{ route('court-cases.index', array_merge(request()->query(), ['deadline_status' => 'overdue'])) }}"
           class="btn btn-outline-danger">
            Dossiers en retard
        </a>

        <a href="{{ route('court-cases.index', array_merge(request()->query(), ['deadline_status' => 'due_soon'])) }}"
           class="btn btn-outline-warning">
            Échéances proches
        </a>

        <a href="{{ route('court-cases.index', array_merge(request()->query(), ['unassigned_only' => 1])) }}"
           class="btn btn-outline-primary">
            Non affectés
        </a>

        <a href="{{ route('court-cases.index', array_merge(request()->query(), ['deadline_status' => 'no_deadline'])) }}"
           class="btn btn-outline-secondary">
            Sans échéance
        </a>
    </div>
</div>

{{-- ALERTES INTELLIGENTES --}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div>
            <div class="text-muted small">Notifications internes</div>
            <div class="h4 mb-0">
                {{ $notificationsCount ?? 0 }} non lue(s)
            </div>
        </div>

        <a href="{{ route('notifications.index', request()->query()) }}"
           class="btn btn-outline-primary">
            Voir les notifications
        </a>
    </div>
</div>

    {{--sumary--}}

    {{-- DASHBOARD PAR RÔLE --}}

    @if(in_array($role, ['president','chamber_president']))

    <div class="row g-4 mb-4">

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-semibold">Répartition par statut</div>
                <div class="card-body" style="height:320px">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-semibold">Répartition par chambre</div>
                <div class="card-body" style="height:320px">
                    <canvas id="chamberChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-semibold">Charge par juge</div>
                <div class="card-body" style="height:320px">
                    <canvas id="judgesChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-semibold">Charge par avocat</div>
                <div class="card-body" style="height:320px">
                    <canvas id="lawyersChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-semibold">Charge par parquet</div>
                <div class="card-body" style="height:320px">
                    <canvas id="prosecutionChart"></canvas>
                </div>
            </div>
        </div>

    </div>

    @endif


    @if($role === 'registry' || $role === 'clerk')

    <div class="row g-4 mb-4">

        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">Dossiers reçus</div>
                <div class="card-body" style="height:320px">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">Distribution</div>
                <div class="card-body" style="height:320px">
                    <canvas id="chamberChart"></canvas>
                </div>
            </div>
        </div>

    </div>

    @endif


    @if($role === 'judge')

    <div class="row g-4 mb-4">

        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">Mes dossiers</div>
                <div class="card-body" style="height:320px">
                    <canvas id="judgesChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">Mes échéances</div>
                <div class="card-body" style="height:320px">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

    </div>

    @endif


    @if($role === 'prosecution')

    <div class="row g-4 mb-4">

        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">Dossiers parquet</div>
                <div class="card-body" style="height:320px">
                    <canvas id="prosecutionChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">Avis en attente</div>
                <div class="card-body" style="height:320px">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

    </div>

    @endif

    @if(in_array($role, ['president','chamber_president']))
        {{-- graphes pilotage --}}
    @endif

    @if(in_array($role, ['registry','clerk']))
        {{-- graphes greffe --}}
    @endif

    @if($role === 'judge')
        {{-- graphes juge --}}
    @endif

    @if($role === 'prosecution')
        {{-- graphes parquet --}}
    @endif

    {{-- TABLEAU DOSSIERS --}}

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">
            Derniers dossiers judiciaires
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table datatable table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Chambre</th>
                            <th>Juge rapporteur</th>
                            <th>Étape actuelle</th>
                            <th>Date réception</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                        $recentCases =
                            $tables['recent_cases']
                            ?? $tables['latest_registry_cases']
                            ?? $tables['latest_prosecution_cases']
                            ?? $tables['my_cases']
                            ?? collect();
                        @endphp

                        @forelse($recentCases as $case)
                            <tr>
                                <td><strong>{{ $case->case_number }}</strong></td>
                                <td>{{ $case->chamber->name ?? 'Non renseignée' }}</td>
                                <td>{{ $case->reportingJudge->display_name ?? '-' }}</td>
                                <td>
                                    <span class="badge text-bg-primary">
                                        {{ $case->current_step_label }}
                                    </span>
                                </td>
                                <td>{{ optional($case->received_at)->format('d/m/Y') }}</td>
                                <td>
                                    <a href="{{ route('court-cases.show', ['courtCase' => $case->id]) }}" class="btn btn-sm btn-outline-primary">
                                        Voir
                                    </a>
                                </td>
                            </tr>
                        @empty
                            
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function buildChart(id, type, labels, data, labelText) {
    const canvas = document.getElementById(id);
    if (!canvas) return;

    new Chart(canvas, {
        type,
        data: {
            labels,
            datasets: [{
                label: labelText,
                data,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
}

const params = new URLSearchParams(window.location.search);

fetch('/api/dashboard/summary?' + params.toString())
    .then(response => response.text())
    .then(text => JSON.parse(text.replace(/^\uFEFF/, '')))
    .then(data => {

        const charts = data.charts || {};

        buildChart(
            'statusChart',
            'doughnut',
            Object.keys(charts.cases_by_status || {}),
            Object.values(charts.cases_by_status || {}),
            'Dossiers'
        );

        buildChart(
            'chamberChart',
            'bar',
            Object.keys(charts.cases_by_chamber || {}),
            Object.values(charts.cases_by_chamber || {}),
            'Dossiers'
        );

        buildChart(
            'judgesChart',
            'bar',
            Object.keys(charts.top_judges || {}),
            Object.values(charts.top_judges || {}),
            'Charge'
        );

        buildChart(
            'lawyersChart',
            'bar',
            Object.keys(charts.top_lawyers || {}),
            Object.values(charts.top_lawyers || {}),
            'Charge'
        );

        buildChart(
            'prosecutionChart',
            'bar',
            Object.keys(charts.monthly_received || {}),
            Object.values(charts.monthly_received || {}),
            'Dossiers'
        );

    })
    .catch(error => {
        console.error('Erreur chargement graphiques', error);
    });
</script>
@endpush