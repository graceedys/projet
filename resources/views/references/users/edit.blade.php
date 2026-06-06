@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h3>Modifier utilisateur</h3>

    <form method="POST" action="{{ route('references.users.update', $row->id) }}">
        @csrf @method('PUT')

        <input name="first_name" value="{{ $row->first_name }}" class="form-control mb-2">
        <input name="last_name" value="{{ $row->last_name }}" class="form-control mb-2">
        <input name="email" value="{{ $row->email }}" class="form-control mb-2">

        <select name="role_id" class="form-select mb-2">
            @foreach($roles as $role)
                <option value="{{ $role->id }}" @selected($row->role_id == $role->id)>
                    {{ $role->name }}
                </option>
            @endforeach
        </select>

        <button class="btn btn-primary">Mettre à jour</button>
    </form>
</div>
@endsection