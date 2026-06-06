@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h3 class="mb-4">Réception — Dossier {{ $case->case_number }}</h3>

    <form method="POST" action="{{ route('court-cases.workflow.reception', ['courtCase' => $case->id] + request()->query()) }}">
        @csrf
       

        <div class="card shadow-sm border-0">
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">Date de réception</label>
                    <input type="datetime-local" name="received_at" class="form-control"
                           value="{{ optional($case->received_at)->format('Y-m-d\TH:i') }}">
                </div>

                <div class="col-12">
                    <button class="btn btn-primary">Enregistrer réception</button>
                    <a href="{{ route('court-cases.show', ['courtCase' => $case->id] + request()->query()) }}" class="btn btn-outline-secondary">Retour</a>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection