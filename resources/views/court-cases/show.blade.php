@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4 gap-2">
        <div>
            <h1 class="h3 mb-1">Dossier {{ $case->case_number }}</h1>
            <p class="text-muted mb-0">{{ $case->subject }}</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('court-cases.index', request()->query()) }}" class="btn btn-outline-secondary">
                Retour à la liste
            </a>

            @if(!empty($case->nextcloud_share_url))
                <a href="{{ $case->nextcloud_share_url }}" target="_blank" class="btn btn-outline-primary">
                    Ouvrir dossier Nextcloud
                </a>
            @endif
        </div>
    </div>

    <div class="alert alert-info d-flex justify-content-between align-items-center">
        <div>
            <strong>Étape actuelle :</strong> {{ $case->current_step_label }}
        </div>
        <span class="badge bg-primary">{{ strtoupper($case->current_step_label) }}</span>
    </div>

   <div class="card shadow-sm border-0 mb-4">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span>Alertes intelligentes</span>
                <span class="badge text-bg-{{ $case->workflow_alert_level }}">
                    {{ count($case->workflow_alerts) }} alerte(s)
                </span>
            </div>

            <div class="card-body">
                @forelse($case->workflow_alerts as $alert)
                    <div class="alert alert-{{ $alert['level'] }} mb-2">
                        {{ $alert['message'] }}
                    </div>
                @empty
                    <div class="alert alert-success mb-0">
                        Aucun point critique détecté.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    @php
        $steps = [
            [
                'label' => '1. Réception',
                'done' => !empty($case->received_at),
                'date' => optional($case->received_at)->format('d/m/Y H:i'),
                'description' => 'Saisine ou réception de la requête et création du dossier'
            ],
            [
                'label' => '2. Distribution',
                'done' => !empty($case->distribution_date),
                'date' => optional($case->distribution_date)->format('d/m/Y H:i'),
                'description' => 'Distribution du dossier par le Premier Président'
            ],
            [
                'label' => '3. Instruction',
                'done' => !empty($case->report_finalized_at) || !empty($case->sent_to_prosecution_at),
                'date' => optional($case->sent_to_prosecution_at)->format('d/m/Y H:i') ?: optional($case->report_finalized_at)->format('d/m/Y H:i'),
                'description' => 'Instruction par le juge rapporteur'
            ],
            [
                'label' => '4. Parquet général',
                'done' => !empty($case->prosecution_opinion_finalized_at),
                'date' => optional($case->prosecution_opinion_finalized_at)->format('d/m/Y H:i'),
                'description' => 'Avis du parquet général'
            ],
            [
                'label' => '5. Jugement',
                'done' => !empty($case->decision_rendered_at),
                'date' => optional($case->decision_rendered_at)->format('d/m/Y H:i'),
                'description' => 'Audience, délibéré, décision et signature'
            ],
        ];
    @endphp

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Cheminement du dossier</div>
        <div class="card-body">
            <div class="row g-3">
                @foreach($steps as $step)
                    <div class="col-md-6 col-xl">
                        <div class="border rounded p-3 h-100">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <strong>{{ $step['label'] }}</strong>
                                <span class="badge text-bg-{{ $step['done'] ? 'success' : 'secondary' }}">
                                    {{ $step['done'] ? 'Terminé' : 'En attente' }}
                                </span>
                            </div>
                            <div class="small text-muted mb-2">{{ $step['description'] }}</div>
                            <div class="small">
                                {{ $step['date'] ?: 'Aucune date enregistrée' }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Actions workflow</div>
        <div class="card-body">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span>Actions workflow</span>
        <span class="badge bg-info text-dark">
            Étape : {{ strtoupper($case->current_step_label) }}
        </span>
    </div>

    <div class="card-body">

        @php
            $role = auth()->user()?->role_code;
        @endphp

        <div class="d-flex flex-wrap gap-2">

            {{-- RÉCEPTION : Greffe --}}
            @if(
                in_array($role, ['admin','registry']) &&
                $case->current_step === 'reception'
            )
                <a class="btn btn-primary"
                href="{{ route('court-cases.workflow.reception.form', ['courtCase' => $case->id] + request()->query()) }}">
                    📥 Saisir réception
                </a>
            @endif


            {{-- DISTRIBUTION : Greffe + Président de chambre --}}
            @if(
                in_array($role, ['admin','registry','chamber_president']) &&
                $case->current_step === 'distribution'
            )
                <a class="btn btn-primary"
                href="{{ route('court-cases.workflow.distribution.form', ['courtCase' => $case->id] + request()->query()) }}">
                    ⚖️ Distribuer dossier
                </a>
            @endif


            {{-- INSTRUCTION : Juge --}}
            @if(
                in_array($role, ['admin','judge']) &&
                $case->current_step === 'instruction'
            )
                <a class="btn btn-info"
                href="{{ route('court-cases.workflow.instruction.form', ['courtCase' => $case->id] + request()->query()) }}">
                    🧑‍⚖️ Instruction
                </a>
            @endif


            {{-- PARQUET --}}
            @if(
                in_array($role, ['admin','prosecution']) &&
                $case->current_step === 'prosecution'
            )
                <a class="btn btn-warning"
                href="{{ route('court-cases.workflow.prosecution.form', ['courtCase' => $case->id] + request()->query()) }}">
                    🏛️ Avis parquet
                </a>
            @endif


            {{-- JUGEMENT : Président de la Cour uniquement --}}
            @if(
                in_array($role, ['admin','president']) &&
                $case->current_step === 'judgment'
            )
                <a class="btn btn-success"
                href="{{ route('court-cases.workflow.judgment.form', ['courtCase' => $case->id] + request()->query()) }}">
                    ✅ Finaliser jugement
                </a>
            @endif

        </div>


            {{-- ===================== --}}
            {{-- FALLBACK (DEBUG) --}}
            {{-- ===================== --}}
            @if(!in_array($case->current_step, ['reception','distribution','instruction','prosecution','judgment']))
                <span class="text-muted small">
                    Aucune action disponible pour cette étape
                </span>
            @endif

        </div>

        <hr class="my-3">

        {{-- INFO CONTEXTE --}}
        <div class="small text-muted">
            Le workflow suit les étapes métier : réception → distribution → instruction → parquet → jugement.
        </div>

    </div>
        </div>
    </div>

    @php
        $nextcloudUrl = $case->nextcloud_share_url;

        if (!$nextcloudUrl && $case->nextcloud_folder_path) {
            $nextcloudUrl = rtrim(env('NEXTCLOUD_WEB_BASE_URL', 'http://localhost:8081'), '/')
                . '/apps/files/files?dir='
                . rawurlencode($case->nextcloud_folder_path);
        }
    @endphp

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Espace documentaire Nextcloud</div>

        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <strong>Dossier Nextcloud :</strong><br>

                    @if($nextcloudUrl)
                        <a href="{{ $nextcloudUrl }}" target="_blank" class="text-decoration-none">
                            {{ $case->nextcloud_folder_path }}
                        </a>
                    @else
                        <span class="text-muted">{{ $case->nextcloud_folder_path ?? 'Non créé' }}</span>
                    @endif
                </div>

                <div class="col-md-6">
                    <strong>Lien dossier :</strong><br>

                    @if($nextcloudUrl)
                        <a href="{{ $nextcloudUrl }}" target="_blank" class="btn btn-sm btn-outline-primary mt-1">
                            Ouvrir dans Nextcloud
                        </a>
                    @else
                        <span class="text-muted">Non disponible</span>
                    @endif
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <form method="POST" action="{{ route('court-cases.nextcloud.provision', ['courtCase' => $case->id] + request()->query()) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary">Créer / vérifier le dossier</button>
                </form>

                <form method="POST" action="{{ route('court-cases.nextcloud.sync', ['courtCase' => $case->id] + request()->query()) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary">Synchroniser les métadonnées</button>
                </form>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">Informations générales</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><strong>N° dossier :</strong> {{ $case->case_number }}</div>
                        <div class="col-md-6"><strong>N° registre :</strong> {{ $case->registry_number }}</div>
                        <div class="col-md-6"><strong>Année :</strong> {{ $case->year }}</div>
                        <div class="col-md-6">
                            <strong>Statut :</strong>
                            <span class="badge text-bg-{{ $case->status_variant }}">{{ $case->status_label }}</span>
                        </div>
                        <div class="col-md-6"><strong>Chambre :</strong> {{ $case->chamber->name ?? '-' }}</div>
                        <div class="col-md-6"><strong>Procédure :</strong> {{ $case->procedureType->name ?? '-' }}</div>
                        <div class="col-md-6"><strong>Matière :</strong> {{ $case->legalMatter->name ?? '-' }}</div>
                        <div class="col-md-6"><strong>Juge rapporteur :</strong> {{ $case->reportingJudge->display_name ?? '-' }}</div>
                        <div class="col-md-6"><strong>Parquet :</strong> {{ $case->prosecutor->display_name ?? '-' }}</div>
                        <div class="col-md-6"><strong>Greffier :</strong> {{ $case->clerk->display_name ?? '-' }}</div>
                        <div class="col-md-6"><strong>Reçu le :</strong> {{ optional($case->received_at)->format('d/m/Y H:i') }}</div>
                        <div class="col-md-6"><strong>Distribution :</strong> {{ optional($case->distribution_date)->format('d/m/Y H:i') }}</div>
                        <div class="col-md-6"><strong>Délai jugement :</strong> {{ $case->judgment_deadline_months ?? '-' }} mois</div>
                        <div class="col-md-6"><strong>Échéance :</strong> {{ optional($case->target_judgment_date)->format('d/m/Y') }}</div>
                        <div class="col-md-12"><strong>Décision attaquée :</strong> {{ $case->challenged_decision_summary ?? '-' }}</div>
                        <div class="col-md-12"><strong>Juridiction d’origine :</strong> {{ $case->source_court_name ?? '-' }}</div>
                        <div class="col-md-12"><strong>Objet :</strong> {{ $case->subject }}</div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">Parties au dossier</div>
                <div class="card-body">
                    @if($case->parties->count())
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Rôle</th>
                                        <th>Nom</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $partyLabels = [
                                            'claimant' => 'Demandeur principal',
                                            'defendant' => 'Défendeur principal',
                                            'applicant' => 'Demandeur principal',
                                            'respondent' => 'Défendeur principal',
                                        ];
                                    @endphp

                                    @foreach($case->parties as $party)
                                        <tr>
                                            <td>{{ $partyLabels[$party->role] ?? \Illuminate\Support\Str::headline($party->role) }}</td>
                                            <td>{{ $party->person->display_name ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-muted">Aucune partie renseignée.</div>
                    @endif
                </div>
            </div>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">Documents liés</div>
                <div class="card-body">
                    @if($case->documents->count())
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Titre</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($case->documents as $document)
                                        <tr>
                                            <td>{{ $document->title ?? $document->name ?? 'Document' }}</td>
                                            <td>{{ $document->document_type ?? '-' }}</td>
                                            <td>{{ optional($document->created_at)->format('d/m/Y H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-muted">Aucun document lié.</div>
                    @endif
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">Historique des transitions</div>
                <div class="card-body">
                    @if($case->workflowTransitions->count())
                        <ul class="list-group list-group-flush">
                            @foreach($case->workflowTransitions as $transition)
                                <li class="list-group-item px-0">
                                    <strong>{{ $transition->action ?? ($transition->to_status ?? 'Transition') }}</strong>
                                    <div class="text-muted small">
                                        {{ optional($transition->created_at)->format('d/m/Y H:i') }}
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="text-muted">Aucune transition enregistrée.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">Synthèse rapide</div>
                <div class="card-body">
                    <p><strong>Demandeur principal :</strong> {{ $case->lead_claimant_name ?? '-' }}</p>
                    <p><strong>Défendeur principal :</strong> {{ $case->lead_defendant_name ?? '-' }}</p>
                    <p>
                        <strong>Retard :</strong>
                        @if($case->is_late)
                            <span class="badge text-bg-danger">En retard</span>
                        @else
                            <span class="badge text-bg-success">OK</span>
                        @endif
                    </p>
                    <p><strong>Jours restants :</strong> {{ $case->days_remaining ?? '-' }}</p>
                    <p><strong>Durée de traitement :</strong> {{ $case->processing_duration_days ?? '-' }}</p>
                </div>
            </div>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">Jugement</div>
                <div class="card-body">
                    <p><strong>Audience :</strong> {{ optional($case->hearing_date)->format('d/m/Y H:i') ?: '-' }}</p>
                    <p><strong>Délibéré :</strong> {{ optional($case->deliberation_date)->format('d/m/Y H:i') ?: '-' }}</p>
                    <p><strong>Décision rendue :</strong> {{ optional($case->decision_rendered_at)->format('d/m/Y H:i') ?: '-' }}</p>
                    <p><strong>N° répertoire :</strong> {{ $case->decision_registry_number ?? '-' }}</p>
                    <p><strong>Résumé décision :</strong> {{ $case->decision_summary ?? '-' }}</p>
                    <p><strong>Décision signée :</strong> {{ optional($case->decision_signed_at)->format('d/m/Y H:i') ?: '-' }}</p>
                    <p><strong>Dossier clos :</strong> {{ optional($case->closed_at)->format('d/m/Y H:i') ?: '-' }}</p>
                </div>
            </div>

           <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">Audit</div>
                <div class="card-body">
                    @if($case->auditLogs->count())
                        <ul class="list-group list-group-flush">
                            @foreach($case->auditLogs->sortByDesc('created_at') as $log)
                                <li class="list-group-item px-0">
                                    <strong>{{ $log->action ?? 'Action' }}</strong>
                                    <div class="border-bottom pb-2 mb-2">
                                        <strong>{{ \Illuminate\Support\Str::headline($log->event_type) }}</strong><br>
                                        <small>{{ optional($log->created_at)->format('d/m/Y H:i') }}</small><br>
                                        <small>Utilisateur : #{{ $log->user_id ?? '-' }}</small>
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                    @else
                        <div class="text-muted">Aucune trace d’audit.</div>
                    @endif
                </div>
            </div>


        </div>
    </div>
</div>
@endsection