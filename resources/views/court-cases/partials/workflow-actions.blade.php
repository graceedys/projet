<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">Actions workflow greffier</div>
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <form method="POST" action="{{ route('court-cases.workflow.reception', ['courtCase' => $case->id] + request()->query()) }}">
                @csrf
                <button class="btn btn-outline-primary">Enregistrer réception</button>
            </form>

            <form method="POST" action="{{ route('court-cases.workflow.distribution', ['courtCase' => $case->id] + request()->query()) }}">
                @csrf
                <button class="btn btn-outline-primary">Enregistrer distribution</button>
            </form>

            <form method="POST" action="{{ route('court-cases.workflow.instruction', ['courtCase' => $case->id] + request()->query()) }}">
                @csrf
                <button class="btn btn-outline-primary">Mettre à jour instruction</button>
            </form>

            <form method="POST" action="{{ route('court-cases.workflow.prosecution', ['courtCase' => $case->id] + request()->query()) }}">
                @csrf
                <button class="btn btn-outline-primary">Mettre à jour parquet</button>
            </form>

            <form method="POST" action="{{ route('court-cases.workflow.judgment', ['courtCase' => $case->id] + request()->query()) }}">
                @csrf
                <button class="btn btn-outline-primary">Mettre à jour jugement</button>
            </form>
        </div>
    </div>
</div>