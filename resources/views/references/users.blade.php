@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h1 class="h3 mb-4">{{ $pageTitle }}</h1>
    <div class="card shadow-sm border-0">
        <div class="card-body table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row->id }}</td>
                            <td>{{ trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')) }}</td>
                            <td>{{ $row->email }}</td>
                            <td>{{ $row->role_id ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection