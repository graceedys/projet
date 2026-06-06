@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h3 class="mb-4">Parquet général — Dossier {{ $case->case_number }}</h3>

    <form method="POST" action="{{ route('court-cases.workflow.prosecution', ['courtCase' => $case->id] + request()->query()) }}">
        @csrf
        
        <div class="card shadow-sm border-0">
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">Avocat général / Parquet</label>
                    <select name="prosecutor_user_id" class="form-select searchable-select">
                        <option value="">Sélectionner</option>
                        @foreach($prosecutors as $prosecutor)
                            <option value="{{ $prosecutor->id }}" @selected($case->prosecutor_user_id == $prosecutor->id)>
                                {{ $prosecutor->display_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Date affectation parquet</label>
                    <input type="datetime-local" name="prosecutor_assigned_at" class="form-control"
                           value="{{ optional($case->prosecutor_assigned_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Avis finalisé</label>
                    <input type="datetime-local" name="prosecution_opinion_finalized_at" class="form-control"
                           value="{{ optional($case->prosecution_opinion_finalized_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Retour au greffe</label>
                    <input type="datetime-local" name="returned_to_registry_at" class="form-control"
                           value="{{ optional($case->returned_to_registry_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-12">
                    <button class="btn btn-primary">Enregistrer parquet</button>
                    <a href="{{ route('court-cases.show', ['courtCase' => $case->id] + request()->query()) }}" class="btn btn-outline-secondary">Retour</a>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection