@extends('layouts.app')

@section('content')
<div class="container-fluid py-2">
    <h1 class="h3 mb-4">{{ $pageTitle }}</h1>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="cs-kpi green">
                <div class="label">Dossiers actifs</div>
                <div class="value">{{ \App\Models\CourtCase::where('status', '!=', 'closed')->count() }}</div>
                <div>En cours</div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="cs-kpi yellow">
                <div class="label">En instruction</div>
                <div class="value">{{ \App\Models\CourtCase::whereIn('status', ['reporting_judge_assigned','instruction_in_progress'])->count() }}</div>
                <div>Chez les juges</div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="cs-kpi red">
                <div class="label">En retard</div>
                <div class="value">
                    {{ \App\Models\CourtCase::whereNotNull('target_judgment_date')->whereDate('target_judgment_date', '<', now())->where('status', '!=', 'closed')->count() }}
                </div>
                <div>À surveiller</div>
            </div>
        </div>
    </div>
</div>
@endsection