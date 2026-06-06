@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h1 class="h3 mb-4">Modifier personne</h1>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('references.persons.update', array_merge(['person' => $row->id], request()->query())) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Type personne</label>
                        <select name="person_type" class="form-select">
                            <option value="individual" @selected(old('person_type', $row->person_type) === 'individual')>Individu</option>
                            <option value="organization" @selected(old('person_type', $row->person_type) === 'organization')>Organisation</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Catégorie</label>
                        <input type="text" name="reference_category" class="form-control" value="{{ old('reference_category', $row->reference_category) }}">
                    </div>

                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                                   @checked(old('is_active', $row->is_active))>
                            <label class="form-check-label" for="is_active">Actif</label>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Prénom</label>
                        <input type="text" name="first_name" class="form-control" value="{{ old('first_name', $row->first_name) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Autres noms</label>
                        <input type="text" name="other_names" class="form-control" value="{{ old('other_names', $row->other_names) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Nom</label>
                        <input type="text" name="last_name" class="form-control" value="{{ old('last_name', $row->last_name) }}">
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Nom organisation</label>
                        <input type="text" name="organization_name" class="form-control" value="{{ old('organization_name', $row->organization_name) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $row->email) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $row->phone) }}">
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Adresse</label>
                        <textarea name="address" class="form-control" rows="2">{{ old('address', $row->address) }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Ville</label>
                        <input type="text" name="city" class="form-control" value="{{ old('city', $row->city) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Pays</label>
                        <input type="text" name="country" class="form-control" value="{{ old('country', $row->country) }}">
                    </div>
                </div>

                <div class="mt-4">
                    <button class="btn btn-primary">Mettre à jour</button>
                    <a href="{{ route('references.persons.index', request()->query()) }}" class="btn btn-outline-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection