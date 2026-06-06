@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">{{ $pageTitle }}</h1>
        <a href="{{ route('references.chambers.create', request()->query()) }}" class="btn btn-primary">
            Ajouter
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->id }}</td>
                            <td>{{ $row->name }}</td>
                            <td class="d-flex gap-2">
                                <a href="{{ route('references.chambers.edit', array_merge(['chamber' => $row->id], request()->query())) }}"
                                   class="btn btn-sm btn-outline-primary">Modifier</a>

                                <form method="POST" action="{{ route('references.chambers.destroy', array_merge(['chamber' => $row->id], request()->query())) }}"
                                      onsubmit="return confirm('Supprimer cette chambre ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted">Aucune donnée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer bg-white d-flex justify-content-center">
            {{ $rows->links() }}
        </div>
    </div>
</div>
@endsection