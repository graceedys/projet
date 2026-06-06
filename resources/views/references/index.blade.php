@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h1 class="h3 mb-4">Référentiels</h1>

    <div class="row g-3">
        <div class="col-md-4">
            <a class="btn btn-outline-primary w-100" href="{{ route('references.chambers.index', request()->query()) }}">Chambres</a>
        </div>
        <div class="col-md-4">
            <a class="btn btn-outline-primary w-100" href="{{ route('references.legal-matters.index', request()->query()) }}">Matières</a>
        </div>
        <div class="col-md-4">
            <a class="btn btn-outline-primary w-100" href="{{ route('references.procedure-types.index', request()->query()) }}">Types de procédure</a>
        </div>
        <div class="col-md-4">
            <a class="btn btn-outline-primary w-100" href="{{ route('references.users.index', request()->query()) }}">Utilisateurs</a>
        </div>
        <div class="col-md-4">
            <a class="btn btn-outline-primary w-100" href="{{ route('references.persons.index', request()->query()) }}">Personnes</a>
        </div>
    </div>
</div>
@endsection