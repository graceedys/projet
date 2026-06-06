@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h3 class="mb-4">Distribution — Dossier {{ $case->case_number }}</h3>

    @if(isset($suggestedJudge) && $suggestedJudge)
        <div class="alert alert-info shadow-sm">
            <strong>Suggestion d’affectation :</strong>
            {{ trim(($suggestedJudge->first_name ?? '') . ' ' . ($suggestedJudge->last_name ?? '')) ?: $suggestedJudge->email }}
            — {{ $suggestedJudge->active_cases }} dossier(s) actif(s),
            {{ $suggestedJudge->overdue_cases }} en retard.
        </div>
    @endif

    @if(isset($judgeLoad) && $judgeLoad->count())
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-semibold">
                Charge actuelle des juges de la chambre
            </div>

            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Juge</th>
                            <th>Dossiers actifs</th>
                            <th>Dossiers en retard</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($judgeLoad as $judgeItem)
                            <tr>
                                <td>
                                    {{ trim(($judgeItem->first_name ?? '') . ' ' . ($judgeItem->last_name ?? '')) ?: $judgeItem->email }}
                                    @if(isset($suggestedJudge) && $suggestedJudge && $suggestedJudge->id == $judgeItem->id)
                                        <span class="badge text-bg-info ms-2">Recommandé</span>
                                    @endif
                                </td>
                                <td>{{ $judgeItem->active_cases }}</td>
                                <td>
                                    <span class="badge {{ $judgeItem->overdue_cases > 0 ? 'text-bg-danger' : 'text-bg-success' }}">
                                        {{ $judgeItem->overdue_cases }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('court-cases.workflow.distribution', ['courtCase' => $case->id] + request()->query()) }}">
        @csrf

        <div class="card shadow-sm border-0">
            <div class="card-body row g-3">

                <div class="col-md-4">
                    <label class="form-label">Chambre désignée</label>
                    <select name="chamber_id" class="form-select searchable-select">
                        <option value="">Sélectionner</option>
                        @foreach($chambers as $chamber)
                            <option value="{{ $chamber->id }}" @selected(old('chamber_id', $case->chamber_id) == $chamber->id)>
                                {{ $chamber->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Juge rapporteur</label>
                    <select name="reporting_judge_user_id" class="form-select searchable-select">
                        <option value="">Sélectionner</option>
                        @foreach($judges as $judge)
                            <option value="{{ $judge->id }}"
                                @selected(old('reporting_judge_user_id', $case->reporting_judge_user_id ?? $suggestedJudge?->id) == $judge->id)>
                                {{ $judge->display_name ?? trim(($judge->first_name ?? '') . ' ' . ($judge->last_name ?? '')) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Date distribution</label>
                    <input type="datetime-local"
                           name="distribution_date"
                           class="form-control"
                           value="{{ optional($case->distribution_date)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Délai de jugement / mois</label>
                    <input type="number"
                           name="judgment_deadline_months"
                           class="form-control"
                           value="{{ old('judgment_deadline_months', $case->judgment_deadline_months) }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Date cible jugement</label>
                    <input type="date"
                           name="target_judgment_date"
                           class="form-control"
                           value="{{ optional($case->target_judgment_date)->format('Y-m-d') }}">
                </div>

                <div class="col-12">
                    <button class="btn btn-primary">
                        Enregistrer distribution
                    </button>

                    <a href="{{ route('court-cases.show', ['courtCase' => $case->id] + request()->query()) }}"
                       class="btn btn-outline-secondary">
                        Retour
                    </a>
                </div>

            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const distributedAt = document.querySelector('[name="distribution_date"]');
    const deadlineMonths = document.querySelector('[name="judgment_deadline_months"]');
    const targetDate = document.querySelector('[name="target_judgment_date"]');

    if (!distributedAt || !deadlineMonths || !targetDate) return;

    function formatDateOnly(date) {
        const yyyy = date.getFullYear();
        const mm = String(date.getMonth() + 1).padStart(2, '0');
        const dd = String(date.getDate()).padStart(2, '0');
        return `${yyyy}-${mm}-${dd}`;
    }

    function calculateDeadline() {
        if (!distributedAt.value) {
            const today = new Date();
            distributedAt.value = `${formatDateOnly(today)}T00:00`;
        }

        const months = parseInt(deadlineMonths.value || 0);

        if (!months || months <= 0) {
            targetDate.value = '';
            return;
        }

        const baseDate = new Date(distributedAt.value);
        baseDate.setMonth(baseDate.getMonth() + months);

        targetDate.value = formatDateOnly(baseDate);
    }

    distributedAt.addEventListener('change', calculateDeadline);
    deadlineMonths.addEventListener('input', calculateDeadline);
});
</script>
@endpush