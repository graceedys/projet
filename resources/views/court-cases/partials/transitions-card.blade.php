<div class="card shadow-sm border-0 h-100">
    <div class="card-header bg-white fw-semibold">Historique des transitions</div>
    <div class="card-body">
        @if(count($timeline['transitions']))
            <ul class="list-group list-group-flush">
                @foreach($timeline['transitions'] as $item)
                    <li class="list-group-item px-0">
                        <div class="fw-semibold">{{ $item['label'] }}</div>
                        <div class="text-muted small">{{ $item['date'] }}</div>
                        @if(!empty($item['meta']))
                            <div class="small">{{ $item['meta'] }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <div class="text-muted">Aucune transition enregistrée.</div>
        @endif
    </div>
</div>
