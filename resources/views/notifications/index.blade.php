@extends('layouts.app')

@section('content')

<div class="container-fluid py-3">

    <div class="d-flex justify-content-between mb-4">
        <h3>Notifications</h3>
    </div>

    <div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">
        Filtres
    </div>

    <div class="card-body">
        <form method="GET" action="{{ route('notifications.index') }}">
            @if(request()->filled('as_role'))
                <input type="hidden" name="as_role" value="{{ request('as_role') }}">
            @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        <option value="">Toutes</option>
                        <option value="overdue_case" @selected(request('type') === 'overdue_case')>
                            Dossiers en retard
                        </option>
                        <option value="due_soon_case" @selected(request('type') === 'due_soon_case')>
                            Échéances proches
                        </option>
                        <option value="undistributed_case" @selected(request('type') === 'undistributed_case')>
                            Dossiers non distribués
                        </option>
                        <option value="pending_prosecution_opinion" @selected(request('type') === 'pending_prosecution_opinion')>
                            Avis parquet en attente
                        </option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Statut</label>
                    <select name="is_read" class="form-select">
                        <option value="">Toutes</option>
                        <option value="0" @selected(request('is_read') === '0')>
                            Non lues
                        </option>
                        <option value="1" @selected(request('is_read') === '1')>
                            Lues
                        </option>
                    </select>
                </div>

                <div class="col-md-4 d-flex align-items-end gap-2">
                    <button class="btn btn-primary">
                        Filtrer
                    </button>

                    <a href="{{ route('notifications.index', request()->only(['as_role'])) }}"
                       class="btn btn-outline-secondary">
                        Réinitialiser
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

    <div class="card shadow-sm border-0">

        <div class="card-body">

            @forelse($notifications as $notification)

                <div class="border rounded p-3 mb-3">

                    <div class="d-flex justify-content-between">

                        <div>

                            <h6 class="mb-1">
                                {{ $notification->title }}
                            </h6>

                            <p class="mb-1 text-muted">
                                {{ $notification->message }}
                            </p>

                            <small class="text-muted">
                                {{ $notification->created_at?->format('d/m/Y H:i') }}
                            </small>
                            <span class="badge {{ $notification->is_read ? 'text-bg-secondary' : 'text-bg-danger' }}">
                                {{ $notification->is_read ? 'Lue' : 'Non lue' }}
                            </span>

                        </div>

                        <div class="text-end">

                            <a href="{{ route('court-cases.show', ['courtCase' => $notification->court_case_id] + request()->query()) }}"
                               class="btn btn-sm btn-outline-primary mb-2">
                                Voir dossier
                            </a>

                           @if(!$notification->is_read)

                                <form method="POST"
                                      action="{{ route('notifications.read', $notification->id) }}">

                                    @csrf

                                    <button class="btn btn-sm btn-success">
                                        Marquer lu
                                    </button>

                                </form>

                            @endif

                        </div>

                    </div>

                </div>

            @empty

                <div class="alert alert-info">
                    Aucune notification.
                </div>

            @endforelse

        </div>

    </div>



         @if($notifications instanceof \Illuminate\Pagination\LengthAwarePaginator)

            <div class="cs-pagination-wrapper">

                <div class="text-muted small">
                    Affichage de {{ $notifications->firstItem() }}
                    à {{ $notifications->lastItem() }}
                    sur {{ $notifications->total() }} notifications
                </div>

                <div class="cs-pagination">
                    {{ $notifications->onEachSide(1)->links('pagination::bootstrap-5') }}
                </div>

            </div>

        @endif

</div>

@endsection