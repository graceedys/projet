<?php

namespace App\Http\Controllers\Api;

use App\Enums\CaseStatus;
use App\Http\Controllers\Controller;
use App\Models\CourtCase;
use Illuminate\Http\JsonResponse;

class CockpitController extends Controller
{
    public function president(): JsonResponse
    {
        $closedValue = CaseStatus::CLOSED->value;

        return response()->json([
            'data' => [
                'kpis' => [
                    'active_cases' => CourtCase::query()
                        ->where('status', '!=', $closedValue)
                        ->count(),

                    'new_cases_30d' => CourtCase::query()
                        ->whereDate('created_at', '>=', now()->subDays(30)->toDateString())
                        ->count(),

                    'closed_cases_30d' => CourtCase::query()
                        ->whereDate('closed_at', '>=', now()->subDays(30)->toDateString())
                        ->count(),

                    'overdue_cases' => CourtCase::query()
                        ->whereNotNull('target_judgment_date')
                        ->whereDate('target_judgment_date', '<', now()->toDateString())
                        ->where('status', '!=', $closedValue)
                        ->count(),
                ],

                'stock_by_chamber' => CourtCase::query()
                    ->selectRaw('chamber_id, COUNT(*) as total')
                    ->with('chamber:id,name')
                    ->groupBy('chamber_id')
                    ->get()
                    ->map(fn ($row) => [
                        'label' => $row->chamber?->name ?? 'Non affectée',
                        'value' => (int) $row->total,
                    ])
                    ->values(),

                'stock_by_status' => CourtCase::query()
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->get()
                    ->map(fn ($row) => [
                        'label' => $this->statusLabel($row->status),
                        'value' => (int) $row->total,
                    ])
                    ->values(),

                'stock_by_matter' => CourtCase::query()
                    ->selectRaw('legal_matter_id, COUNT(*) as total')
                    ->with('legalMatter:id,name')
                    ->groupBy('legal_matter_id')
                    ->get()
                    ->map(fn ($row) => [
                        'label' => $row->legalMatter?->name ?? 'Non renseignée',
                        'value' => (int) $row->total,
                    ])
                    ->values(),
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    protected function statusLabel($status): string
    {
        if ($status instanceof CaseStatus) {
            return $status->label();
        }

        $resolved = CaseStatus::fromLabelOrValue((string) $status);

        return $resolved?->label() ?? (string) $status;
    }
}