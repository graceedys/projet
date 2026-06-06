<div class="card shadow-sm border-0 h-100">
    <div class="card-header bg-white fw-semibold">Actions rapides</div>
    <div class="card-body d-grid gap-3">
        @if($actions['can_assign_judge'])
            <form method="POST" action="{{ route('court-cases.quick-actions.assign-judge', $courtCase) }}">
                @csrf
                <label class="form-label">Affecter un juge rapporteur</label>
                <div class="input-group">
                    <select name="reporting_judge_user_id" class="form-select" required>
                        <option value="">Sélectionner</option>
                        @foreach($judges as $judge)
                            <option value="{{ $judge->id }}" @selected($courtCase->reporting_judge_user_id == $judge->id)>{{ $judge->name }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-primary" type="submit">Affecter</button>
                </div>
            </form>
        @endif

        @if($actions['can_finalize_report'])
            <form method="POST" action="{{ route('court-cases.quick-actions.mark-report-finalized', $courtCase) }}">
                @csrf
                <button class="btn btn-outline-primary w-100" type="submit">Marquer le rapport comme finalisé</button>
            </form>
        @endif

        @if($actions['can_mark_decision_rendered'])
            <form method="POST" action="{{ route('court-cases.quick-actions.mark-decision-rendered', $courtCase) }}">
                @csrf
                <button class="btn btn-outline-success w-100" type="submit">Enregistrer la décision rendue</button>
            </form>
        @endif

        @if($actions['can_close_case'])
            <form method="POST" action="{{ route('court-cases.quick-actions.close', $courtCase) }}">
                @csrf
                <button class="btn btn-outline-dark w-100" type="submit">Clôturer le dossier</button>
            </form>
        @endif
    </div>
</div>
