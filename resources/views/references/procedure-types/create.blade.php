@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h3>Nouveau type de procédure</h3>

    <form method="POST" action="{{ route('references.procedure-types.store') }}">
        @csrf

        <div class="mb-3">
            <label>Nom</label>
            <input type="text" name="name" class="form-control">
        </div>

        <div class="mb-3">
            <label>Code</label>
            <input type="text" name="code" class="form-control" value="{{ old('code') }}" placeholder="Ex: civile">
        </div>

        <button class="btn btn-primary">Enregistrer</button>
    </form>
</div>
@endsection