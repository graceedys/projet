@extends('layouts.app')

@section('content')

<div class="container-fluid py-3">

    <h3 class="mb-4">Journal d’activité</h3>

    <div class="card shadow-sm border-0">

        <div class="card-body">

            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Dossier</th>
                        <th>Action</th>
                        <th>Ancien statut</th>
                        <th>Nouveau statut</th>
                        <th>Utilisateur</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($rows as $row)

                        <tr>

                            <td>
                                {{ $row->changed_at?->format('d/m/Y H:i') }}
                            </td>

                            <td>
                                {{ $row->courtCase?->case_number ?? '-' }}
                            </td>

                            <td>
                                {{ \Illuminate\Support\Str::headline($row->action) }}
                            </td>

                            <td>
                                {{ $row->from_status ?? '-' }}
                            </td>

                            <td>
                                {{ $row->to_status ?? '-' }}
                            </td>

                            <td>
                                {{ $row->performedByUser?->display_name ?? '-' }}
                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

             @if($rows instanceof \Illuminate\Pagination\LengthAwarePaginator)

            <div class="cs-pagination-wrapper">

                <div class="text-muted small">
                    Affichage de {{ $rows->firstItem() }}
                    à {{ $rows->lastItem() }}
                    sur {{ $rows->total() }} actions
                </div>

                <div class="cs-pagination">
                    {{ $rows->onEachSide(1)->links('pagination::bootstrap-5') }}
                </div>

            </div>

        @endif

        </div>

    </div>

</div>

@endsection