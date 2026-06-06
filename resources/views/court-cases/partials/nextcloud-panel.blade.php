<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">Espace documentaire Nextcloud</div>
    <div class="card-body">
        <p><strong>Dossier :</strong> {{ $case->nextcloud_folder_path ?? 'Non créé' }}</p>

        @if($case->nextcloud_share_url)
            <p>
                <a href="{{ $case->nextcloud_share_url }}" class="btn btn-outline-primary" target="_blank">
                    Ouvrir le dossier Nextcloud
                </a>
            </p>
        @endif

        <div class="d-flex gap-2 flex-wrap">
            <form method="POST" action="{{ route('court-cases.nextcloud.provision', ['courtCase' => $case->id] + request()->query()) }}">
                @csrf
                <button class="btn btn-outline-secondary">Créer le dossier</button>
            </form>

            <form method="POST" action="{{ route('court-cases.nextcloud.sync', ['courtCase' => $case->id] + request()->query()) }}">
                @csrf
                <button class="btn btn-outline-secondary">Synchroniser les métadonnées</button>
            </form>
        </div>
    </div>
</div>