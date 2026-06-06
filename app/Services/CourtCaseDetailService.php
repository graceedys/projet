<?php

namespace App\Services;

use App\Models\Chamber;
use App\Models\CourtCase;
use App\Models\User;

class CourtCaseDetailService
{
    public function build(CourtCase $courtCase, $user): array
    {
        $case = CourtCase::with([
            'chamber',
            'procedureType',
            'legalMatter',
            'reportingJudge.role',
            'prosecutor.role',
            'clerk.role',
            'parties.person',
            'documents',
            'hearings',
            'workflowTransitions',
            'auditLogs',
            'workflowNotifications',
        ])->findOrFail($courtCase->id);

        $role = $this->resolveRole($user);

        return [
            'pageTitle' => 'Fiche dossier',
            'case' => $case,
            'role' => $role,
            'profileRole' => $role,
            'profileMenu' => [
                ['route' => 'dashboard', 'label' => 'Dashboard'],
                ['route' => 'court-cases.index', 'label' => 'Dossiers'],
                ['route' => 'court-cases.create', 'label' => 'Nouveau dossier'],
                ['route' => 'references.index', 'label' => 'Référentiels'],
            ],

            'judges' => User::withRoleCode('judge')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(),

            'prosecutors' => User::withRoleCode('prosecution')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(),

            'clerks' => User::withRoleCode('registry')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(),

            'presidents' => User::withRoleCode('president')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(),

            'filterOptions' => [
                'chambers' => Chamber::orderBy('name')->get(),
            ],

            'quickActions' => $this->buildQuickActions($case),
        ];
    }

    protected function resolveRole($user): string
    {
        if (!$user) {
            return 'president';
        }

        if (!empty($user->role_code)) {
            return $user->role_code;
        }

        if (is_string($user->role ?? null)) {
            return $user->role;
        }

        return 'general';
    }

    protected function buildQuickActions(CourtCase $case): array
    {
        $actions = [
            [
                'label' => 'Retour à la liste',
                'url' => route('court-cases.index', request()->query()),
                'class' => 'btn btn-outline-secondary',
            ],
        ];

        if (!empty($case->nextcloud_share_url)) {
            $actions[] = [
                'label' => 'Ouvrir dossier Nextcloud',
                'url' => $case->nextcloud_share_url,
                'class' => 'btn btn-outline-primary',
                'target' => '_blank',
            ];
        }

        return $actions;
    }
}