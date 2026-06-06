@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <div class="d-flex justify-content-between mb-3">
        <h3>Utilisateurs</h3>
        <a href="{{ route('references.users.create') }}" class="btn btn-primary">Ajouter</a>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th width="150">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row->first_name }} {{ $row->last_name }}</td>
                            <td>{{ $row->email }}</td>
                            <td>{{ $row->role->name ?? '' }}</td>
                            <td class="d-flex gap-2">
                                <a href="{{ route('references.users.edit', $row->id) }}" class="btn btn-sm btn-outline-primary">Modifier</a>

                                <form method="POST" action="{{ route('references.users.destroy', $row->id) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{ $rows->links() }}
        </div>
    </div>
</div>
@endsection