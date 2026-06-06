@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h3 class="mb-4">Instruction — Dossier {{ $case->case_number }}</h3>

    <form method="POST" action="{{ route('court-cases.workflow.instruction', ['courtCase' => $case->id] + request()->query()) }}">
        @csrf
        
        <div class="card shadow-sm border-0">
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">Juge rapporteur</label>
                    <select name="reporting_judge_user_id" class="form-select searchable-select">
                        <option value="">Sélectionner</option>
                        @foreach($judges as $judge)
                            <option value="{{ $judge->id }}" @selected($case->reporting_judge_user_id == $judge->id)>
                                {{ $judge->display_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Date de désignation juge</label>
                    <input type="datetime-local" name="reporting_judge_assigned_at" class="form-control"
                           value="{{ optional($case->reporting_judge_assigned_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Notification requête</label>
                    <input type="datetime-local" name="request_notified_at" class="form-control"
                           value="{{ optional($case->request_notified_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Mémoire en réponse reçu</label>
                    <input type="datetime-local" name="response_memo_received_at" class="form-control"
                           value="{{ optional($case->response_memo_received_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Mémoire signifié</label>
                    <input type="datetime-local" name="response_memo_notified_at" class="form-control"
                           value="{{ optional($case->response_memo_notified_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Rapport finalisé</label>
                    <input type="datetime-local" name="report_finalized_at" class="form-control"
                           value="{{ optional($case->report_finalized_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Projet d’arrêt finalisé</label>
                    <input type="datetime-local" name="draft_decision_finalized_at" class="form-control"
                           value="{{ optional($case->draft_decision_finalized_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Transmission parquet</label>
                    <input type="datetime-local" name="sent_to_prosecution_at" class="form-control"
                           value="{{ optional($case->sent_to_prosecution_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-12">
                    <button class="btn btn-primary">Enregistrer instruction</button>
                    <a href="{{ route('court-cases.show', ['courtCase' => $case->id] + request()->query()) }}" class="btn btn-outline-secondary">Retour</a>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection