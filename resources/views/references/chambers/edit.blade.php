@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h1 class="h3 mb-4">{{ $pageTitle }}</h1>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('references.chambers.update', array_merge(['chamber' => $row->id], request()->query())) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Nom</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $row->name) }}" required>
                </div>

                <button class="btn btn-primary">Mettre à jour</button>
                <a href="{{ route('references.chambers.index', request()->query()) }}" class="btn btn-outline-secondary">Annuler</a>
            </form>
        </div>
    </div>
</div>
@endsection