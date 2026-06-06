<div class="card shadow-sm border-0 h-100">
    <div class="card-header bg-white fw-semibold">Intégrations documentaires</div>
    <div class="card-body d-grid gap-3">
        <div>
            <div class="text-muted small">Chemin Nextcloud</div>
            <div>{{ $integration['nextcloud_path'] ?? '-' }}</div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if(!empty($integration['nextcloud_url']))
                <a href="{{ $integration['nextcloud_url'] }}" target="_blank" class="btn btn-success">Ouvrir Nextcloud</a>
            @else
                <button class="btn btn-success" disabled>Ouvrir Nextcloud</button>
            @endif

            @if(!empty($integration['onlyoffice_url']))
                <a href="{{ $integration['onlyoffice_url'] }}" target="_blank" class="btn btn-primary">Ouvrir ONLYOFFICE</a>
            @else
                <button class="btn btn-primary" disabled>Ouvrir ONLYOFFICE</button>
            @endif
        </div>

        <div class="small text-muted">
            Adapte l’URL ONLYOFFICE si ton environnement utilise un endpoint distinct de Nextcloud.
        </div>
    </div>
</div>
