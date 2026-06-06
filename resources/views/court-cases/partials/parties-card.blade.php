<div class="card shadow-sm border-0 h-100">
    <div class="card-header bg-white fw-semibold">Parties</div>
    <div class="card-body">
        @if(count($parties))
            <ul class="list-group list-group-flush">
                @foreach($parties as $party)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>{{ $party['name'] }}</span>
                        <span class="badge text-bg-secondary">{{ ucfirst($party['role']) }}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="text-muted">Aucune partie enregistrée.</div>
        @endif
    </div>
</div>
