@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <div class="d-flex justify-content-between mb-3">
        <h3>Types de procédure</h3>
        <a href="{{ route('references.procedure-types.create') }}" class="btn btn-primary">Ajouter</a>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th width="150">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row->id }}</td>
                            <td>{{ $row->name }}</td>
                            <td>{{ $row->code }}</td>
                            <td class="d-flex gap-2">
                                <a href="{{ route('references.procedure-types.edit', $row->id) }}" class="btn btn-sm btn-outline-primary">Modifier</a>

                                <form method="POST" action="{{ route('references.procedure-types.destroy', $row->id) }}">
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