@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h1 class="h3 mb-4">{{ $pageTitle }}</h1>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('court-cases.store', request()->query()) }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Année</label>
                        <input type="number" name="year" class="form-control" value="{{ old('year', date('Y')) }}" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">N° dossier</label>
                        <input type="text"
                            class="form-control bg-light"
                            value="Auto : 0001/{{ date('Y') }}"
                            readonly>
                    </div>

                   
                    <div class="col-md-3">
                        <label class="form-label">N° registre</label>
                        <input type="text" name="registry_number" class="form-control" value="{{ old('registry_number') }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Date réception</label>
                        <input type="datetime-local" name="received_at" class="form-control" value="{{ old('received_at') }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Type de procédure</label>
                        <select name="procedure_type_id" class="form-select searchable-select">
                            <option value="">Sélectionner</option>
                            @foreach($procedureTypes as $type)
                                <option value="{{ $type->id }}" @selected(old('procedure_type_id') == $type->id)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Matière</label>
                        <select name="legal_matter_id" class="form-select searchable-select">
                            <option value="">Sélectionner</option>
                            @foreach($legalMatters as $matter)
                                <option value="{{ $matter->id }}" @selected(old('legal_matter_id') == $matter->id)>{{ $matter->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Chambre</label>
                        <select name="chamber_id" class="form-select searchable-select">
                            <option value="">Sélectionner</option>
                            @foreach($chambers as $chamber)
                                <option value="{{ $chamber->id }}" @selected(old('chamber_id') == $chamber->id)>{{ $chamber->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Objet</label>
                        <textarea name="subject" class="form-control" rows="2" required>{{ old('subject') }}</textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Priorité</label>
                        <select name="priority" class="form-select">
                            <option value="normal">Normale</option>
                            <option value="urgent">Urgente</option>
                            <option value="critique">Critique</option>
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Décision attaquée</label>
                        <textarea name="challenged_decision_summary" class="form-control" rows="2">{{ old('challenged_decision_summary') }}</textarea>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Juridiction d’origine</label>
                        <input type="text" name="source_court_name" class="form-control" value="{{ old('source_court_name') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Demandeur principal</label>
                        <small class="text-muted">
                            Si la personne n’existe pas, elle sera créée automatiquement.
                        </small>
                        <input type="text" name="claimant_name" class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Défendeur principal</label>
                        <small class="text-muted">
                            Si la personne n’existe pas, elle sera créée automatiquement.
                        </small>
                        <input type="text" name="defendant_name" class="form-control" required>
                    </div>

                    <div class="col-md-12">
                        <div class="alert alert-light border mb-0">
                            Le dossier est créé même si la synchronisation Nextcloud échoue. Le dossier documentaire peut être relancé depuis la fiche dossier.
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button class="btn btn-primary">Créer le dossier</button>
                    <a href="{{ route('court-cases.index', request()->query()) }}" class="btn btn-outline-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection