<div class="card shadow-sm border-0 h-100">
    <div class="card-header bg-white fw-semibold">Documents liés</div>
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Type</th>
                    <th>Statut</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $document)
                    <tr>
                        <td>{{ $document['title'] }}</td>
                        <td>{{ $document['type'] }}</td>
                        <td>{{ $document['status'] }}</td>
                        <td>{{ $document['created_at'] }}</td>
                        <td>
                            @if(!empty($document['url']))
                                <a href="{{ $document['url'] }}" target="_blank" class="btn btn-sm btn-outline-primary">Ouvrir</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted">Aucun document lié.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
