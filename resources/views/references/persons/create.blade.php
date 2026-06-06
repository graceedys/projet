@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h1 class="h3 mb-4">Nouvelle personne</h1>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('references.persons.store', request()->query()) }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Type personne</label>
                        <select name="person_type" class="form-select">
                            <option value="individual">Individu</option>
                            <option value="organization">Organisation</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Catégorie</label>
                        <input type="text" name="reference_category" class="form-control" value="{{ old('reference_category') }}" placeholder="claimant / defendant / lawyer">
                    </div>

                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" checked>
                            <label class="form-check-label" for="is_active">Actif</label>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Prénom</label>
                        <input type="text" name="first_name" class="form-control" value="{{ old('first_name') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Autres noms</label>
                        <input type="text" name="other_names" class="form-control" value="{{ old('other_names') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Nom</label>
                        <input type="text" name="last_name" class="form-control" value="{{ old('last_name') }}">
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Nom organisation</label>
                        <input type="text" name="organization_name" class="form-control" value="{{ old('organization_name') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Adresse</label>
                        <textarea name="address" class="form-control" rows="2">{{ old('address') }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Ville</label>
                        <input type="text" name="city" class="form-control" value="{{ old('city') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Pays</label>
                        <input type="text" name="country" class="form-control" value="{{ old('country') }}">
                    </div>
                </div>

                <div class="mt-4">
                    <button class="btn btn-primary">Créer</button>
                    <a href="{{ route('references.persons.index', request()->query()) }}" class="btn btn-outline-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection