@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h3>Modifier type de procédure</h3>

    <form method="POST" action="{{ route('references.procedure-types.update', $row->id) }}">
        @csrf @method('PUT')

        <div class="mb-3">
            <label>Nom</label>
            <input type="text" name="name" value="{{ $row->name }}" class="form-control">
        </div>

        <div class="mb-3">
            <label>Code</label>
            <input type="text" name="code" value="{{ $row->code }}" class="form-control">
        </div>

        <button class="btn btn-primary">Mettre à jour</button>
    </form>
</div>
@endsection