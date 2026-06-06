@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h3>Nouvel utilisateur</h3>

    <form method="POST" action="{{ route('references.users.store') }}">
        @csrf

        <input name="first_name" class="form-control mb-2" placeholder="Prénom">
        <input name="last_name" class="form-control mb-2" placeholder="Nom">
        <input name="email" class="form-control mb-2" placeholder="Email">

        <select name="role_id" class="form-select mb-2">
            @foreach($roles as $role)
                <option value="{{ $role->id }}">{{ $role->name }}</option>
            @endforeach
        </select>

        <input type="password" name="password" class="form-control mb-2" placeholder="Mot de passe">

        <button class="btn btn-primary">Créer</button>
    </form>
</div>
@endsection