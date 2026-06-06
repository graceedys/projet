@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h3 class="mb-4">Jugement — Dossier {{ $case->case_number }}</h3>

    <form method="POST" action="{{ route('court-cases.workflow.judgment', ['courtCase' => $case->id] + request()->query()) }}">
        @csrf
        
        <div class="card shadow-sm border-0">
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">Date audience</label>
                    <input type="datetime-local" name="hearing_date" class="form-control"
                           value="{{ optional($case->hearing_date)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Date délibéré</label>
                    <input type="datetime-local" name="deliberation_date" class="form-control"
                           value="{{ optional($case->deliberation_date)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Décision rendue</label>
                    <input type="datetime-local" name="decision_rendered_at" class="form-control"
                           value="{{ optional($case->decision_rendered_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">N° répertoire arrêt</label>
                    <input type="text" name="decision_registry_number" class="form-control"
                           value="{{ $case->decision_registry_number }}">
                </div>

                <div class="col-md-8">
                    <label class="form-label">Résumé décision</label>
                    <input type="text" name="decision_summary" class="form-control"
                           value="{{ $case->decision_summary }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Date signature</label>
                    <input type="datetime-local" name="decision_signed_at" class="form-control"
                           value="{{ optional($case->decision_signed_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Date clôture</label>
                    <input type="datetime-local" name="closed_at" class="form-control"
                           value="{{ optional($case->closed_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-12">
                    <button class="btn btn-success">Finaliser jugement</button>
                    <a href="{{ route('court-cases.show', ['courtCase' => $case->id] + request()->query()) }}" class="btn btn-outline-secondary">Retour</a>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection