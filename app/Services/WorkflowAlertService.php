<?php

namespace App\Services;

use App\Models\CourtCase;
use App\Models\User;
use App\Models\WorkflowNotification;

class WorkflowAlertService
{
    public function generate(): int
    {
        $count = 0;

        $count += $this->alertOverdueCases();
        $count += $this->alertDueSoonCases();
        $count += $this->alertUndistributedCases();
        $count += $this->alertPendingProsecutionOpinions();

        return $count;
    }

    protected function alertOverdueCases(): int
    {
        $presidents = User::withRoleCode('president')->get();

        $cases = CourtCase::whereNotNull('target_judgment_date')
            ->whereDate('target_judgment_date', '<', now())
            ->whereNull('closed_at')
            ->get();

        return $this->notifyUsers($presidents, $cases, 'overdue_case', 'Dossier en retard');
    }

    protected function alertDueSoonCases(): int
    {
        $users = User::whereHas('role', function ($q) {
            $q->whereIn('code', ['judge', 'registry', 'clerk']);
        })->get();

        $cases = CourtCase::whereNotNull('target_judgment_date')
            ->whereDate('target_judgment_date', '>=', now())
            ->whereDate('target_judgment_date', '<=', now()->addMonths(6))
            ->whereNull('closed_at')
            ->get();

        return $this->notifyUsers($users, $cases, 'due_soon_case', 'Échéance proche');
    }

    protected function alertUndistributedCases(): int
    {
        $clerks = User::whereHas('role', function ($q) {
            $q->whereIn('code', ['registry', 'clerk']);
        })->get();

        $cases = CourtCase::whereNotNull('received_at')
            ->whereNull('distribution_date')
            ->whereDate('received_at', '<=', now()->subDays(2))
            ->whereNull('closed_at')
            ->get();

        return $this->notifyUsers($clerks, $cases, 'undistributed_case', 'Dossier non distribué');
    }

    protected function alertPendingProsecutionOpinions(): int
    {
        $prosecutors = User::whereHas('role', function ($q) {
            $q->whereIn('code', ['prosecution', 'prosecutor']);
        })->get();

        $cases = CourtCase::whereNotNull('sent_to_prosecution_at')
            ->whereNull('prosecution_opinion_finalized_at')
            ->whereNull('closed_at')
            ->get();

        return $this->notifyUsers($prosecutors, $cases, 'pending_prosecution_opinion', 'Avis parquet en attente');
    }

    protected function notifyUsers($users, $cases, string $type, string $title): int
    {
        $count = 0;

        foreach ($users as $user) {
            foreach ($cases as $case) {
                WorkflowNotification::firstOrCreate(
                    [
                        'court_case_id' => $case->id,
                        'user_id' => $user->id,
                        'type' => $type,
                    ],
                    [
                        'title' => $title,
                        'message' => "{$title} : dossier {$case->case_number}",
                        'payload' => [
                            'case_number' => $case->case_number,
                            'deadline' => optional($case->target_judgment_date)->format('Y-m-d'),
                        ],
                        'is_read' => false,
                        'sent_at' => now(),
                    ]
                );

                $count++;
            }
        }

        return $count;
    }
}