@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Personnes</h1>
        <a href="{{ route('references.persons.create', request()->query()) }}" class="btn btn-primary">Ajouter</a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom / Organisation</th>
                        <th>Type personne</th>
                        <th>Catégorie</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Actif</th>
                        <th width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->id }}</td>
                            <td>{{ $row->display_name }}</td>
                            <td>{{ $row->person_type }}</td>
                            <td>{{ $row->reference_category }}</td>
                            <td>{{ $row->email }}</td>
                            <td>{{ $row->phone }}</td>
                            <td>
                                @if($row->is_active)
                                    <span class="badge text-bg-success">Oui</span>
                                @else
                                    <span class="badge text-bg-secondary">Non</span>
                                @endif
                            </td>
                            <td class="d-flex gap-2">
                                <a href="{{ route('references.persons.edit', array_merge(['person' => $row->id], request()->query())) }}"
                                   class="btn btn-sm btn-outline-primary">Modifier</a>

                                <form method="POST"
                                      action="{{ route('references.persons.destroy', array_merge(['person' => $row->id], request()->query())) }}"
                                      onsubmit="return confirm('Supprimer cette personne ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">Aucune personne trouvée.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="d-flex justify-content-center">
                {{ $rows->links() }}
            </div>
        </div>
    </div>
</div>
@endsection