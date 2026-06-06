@php
    $steps = [
        ['key' => 'reception', 'label' => '1. Réception', 'done' => !empty($case->received_at), 'date' => optional($case->received_at)->format('d/m/Y H:i')],
        ['key' => 'distribution', 'label' => '2. Distribution', 'done' => !empty($case->distribution_date), 'date' => optional($case->distribution_date)->format('d/m/Y H:i')],
        ['key' => 'instruction', 'label' => '3. Instruction', 'done' => !empty($case->report_finalized_at) || !empty($case->sent_to_prosecution_at), 'date' => optional($case->sent_to_prosecution_at)->format('d/m/Y H:i')],
        ['key' => 'prosecution', 'label' => '4. Parquet général', 'done' => !empty($case->prosecution_opinion_finalized_at), 'date' => optional($case->prosecution_opinion_finalized_at)->format('d/m/Y H:i')],
        ['key' => 'judgment', 'label' => '5. Jugement', 'done' => !empty($case->decision_rendered_at), 'date' => optional($case->decision_rendered_at)->format('d/m/Y H:i')],
    ];
@endphp

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">Cheminement du dossier</div>
    <div class="card-body">
        <div class="row g-3">
            @foreach($steps as $step)
                <div class="col-md-6 col-xl-4">
                    <div class="border rounded p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>{{ $step['label'] }}</strong>
                            <span class="badge text-bg-{{ $step['done'] ? 'success' : 'secondary' }}">
                                {{ $step['done'] ? 'Terminé' : 'En attente' }}
                            </span>
                        </div>
                        <div class="text-muted small">
                            {{ $step['date'] ?: 'Aucune date enregistrée' }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>