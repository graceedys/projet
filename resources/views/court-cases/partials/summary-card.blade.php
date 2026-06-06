<div class="card shadow-sm border-0 h-100">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span>Informations synthétiques</span>
        <span class="badge text-bg-{{ $summary['status_variant'] }}">{{ $summary['status_label'] }}</span>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6"><strong>N° dossier :</strong> {{ $summary['case_number'] ?? '-' }}</div>
            <div class="col-md-6"><strong>N° registre :</strong> {{ $summary['registry_number'] ?? '-' }}</div>
            <div class="col-md-6"><strong>Année :</strong> {{ $summary['year'] ?? '-' }}</div>
            <div class="col-md-6"><strong>Chambre :</strong> {{ $summary['chamber'] }}</div>
            <div class="col-md-6"><strong>Procédure :</strong> {{ $summary['procedure_type'] }}</div>
            <div class="col-md-6"><strong>Matière :</strong> {{ $summary['legal_matter'] }}</div>
            <div class="col-md-6"><strong>Juge rapporteur :</strong> {{ $summary['reporting_judge'] }}</div>
            <div class="col-md-6"><strong>Procureur :</strong> {{ $summary['prosecutor'] }}</div>
            <div class="col-md-6"><strong>Reçu le :</strong> {{ $summary['received_at'] }}</div>
            <div class="col-md-6"><strong>Échéance :</strong> {{ $summary['target_judgment_date'] ?? '-' }}</div>
            <div class="col-md-6"><strong>Décision rendue :</strong> {{ $summary['decision_rendered_at'] ?? '-' }}</div>
            <div class="col-md-6"><strong>Clôturé le :</strong> {{ $summary['closed_at'] ?? '-' }}</div>
            <div class="col-12"><strong>Objet :</strong> {{ $summary['subject'] ?? '-' }}</div>
        </div>

        <hr>

        <div class="row g-3 text-center">
            <div class="col-md-4">
                <div class="p-3 rounded bg-light">
                    <div class="text-muted small">Retard</div>
                    <div class="fw-bold {{ $summary['is_late'] ? 'text-danger' : 'text-success' }}">
                        {{ $summary['is_late'] ? 'Oui' : 'Non' }}
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded bg-light">
                    <div class="text-muted small">Jours restants</div>
                    <div class="fw-bold">{{ $summary['days_remaining'] ?? '-' }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded bg-light">
                    <div class="text-muted small">Durée traitement</div>
                    <div class="fw-bold">{{ $summary['processing_duration_days'] ?? '-' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
