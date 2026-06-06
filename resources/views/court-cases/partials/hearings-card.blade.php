<div class="card shadow-sm border-0 h-100">
    <div class="card-header bg-white fw-semibold">Audiences</div>
    <div class="card-body">
        @if(count($hearings))
            <ul class="list-group list-group-flush">
                @foreach($hearings as $hearing)
                    <li class="list-group-item px-0">
                        <div class="fw-semibold">{{ $hearing['title'] }}</div>
                        <div class="small text-muted">{{ $hearing['scheduled_at'] }}</div>
                        <div class="small">{{ $hearing['location'] }} • {{ $hearing['status'] }}</div>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="text-muted">Aucune audience enregistrée.</div>
        @endif
    </div>
</div>
