@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h1 class="h3 mb-4">{{ $pageTitle }}</h1>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <h5>Accès Nextcloud</h5>
            <p class="text-muted">
                Les dossiers judiciaires sont classés par année, matière et numéro de dossier.
            </p>

            <a href="http://localhost:8081/apps/files/files?dir=/Cours_Supreme" target="_blank" class="btn btn-success">
                Ouvrir Nextcloud
            </a>
        </div>
    </div>
</div>
@endsection