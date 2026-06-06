<div class="card shadow-sm border-0 h-100">
    <div class="card-header bg-white fw-semibold">Timeline métier</div>
    <div class="card-body">
        @if(count($timeline['milestones']))
            <div class="timeline-simple">
                @foreach($timeline['milestones'] as $item)
                    <div class="d-flex gap-3 mb-3">
                        <div><span class="badge text-bg-{{ $item['variant'] }}">●</span></div>
                        <div>
                            <div class="fw-semibold">{{ $item['label'] }}</div>
                            <div class="text-muted small">{{ $item['date'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-muted">Aucun jalon disponible.</div>
        @endif
    </div>
</div>
