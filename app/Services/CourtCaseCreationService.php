<?php

namespace App\Services;

use App\Models\CaseParty;
use App\Models\CourtCase;
use Illuminate\Support\Facades\DB;
use Throwable;

class CourtCaseCreationService
{
    public function create(array $data, ?object $actor = null): CourtCase
    {
        return DB::transaction(function () use ($data, $actor) {
            $year = (int) $data['year'];

            $nextOrder = (
                CourtCase::where('year', $year)->max('order_number') ?? 0
            ) + 1;

            $courtCase = CourtCase::create([
                'order_number' => $nextOrder,
                'year' => $year,
                'case_number' => $data['case_number'],
                'registry_number' => $data['registry_number'] ?? null,
                'received_at' => $data['received_at'],
                'procedure_type_id' => $data['procedure_type_id'] ?? null,
                'legal_matter_id' => $data['legal_matter_id'] ?? null,
                'chamber_id' => $data['chamber_id'] ?? null,
                'subject' => $data['subject'],
                'challenged_decision_summary' => $data['challenged_decision_summary'] ?? null,
                'source_court_name' => $data['source_court_name'] ?? null,
                'status' => 'received',
                'created_by' => $actor->id ?? null,
                'updated_by' => $actor->id ?? null,
            ]);

            \App\Models\WorkflowTransition::create([
                'court_case_id' => $courtCase->id,
                'action' => 'reception',
                'from_status' => null,
                'to_status' => 'received',
                'performed_by' => $actor->id ?? null,
                'metadata' => [
                    'message' => 'Création et réception initiale du dossier',
                    'case_number' => $courtCase->case_number,
                ],
                'changed_at' => now(),
            ]);

            if (class_exists(\App\Models\AuditLog::class)) {
                \App\Models\AuditLog::create([
                    'court_case_id' => $courtCase->id,
                    'user_id' => $actor->id ?? null,
                    'action' => 'Création du dossier',
                    'old_values' => null,
                    'new_values' => [
                        'case_number' => $courtCase->case_number,
                        'received_at' => $courtCase->received_at,
                        'status' => $courtCase->status,
                    ],
                    'metadata' => [
                        'message' => 'Le dossier a été créé et réceptionné.',
                    ],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->syncMainParties($courtCase, $data);

            return $courtCase->fresh(['parties.person']);
        });
    }

    protected function syncMainParties(CourtCase $courtCase, array $data): void
    {
        $claimantId = $data['claimant_person_id'] ?? null;
        $defendantId = $data['defendant_person_id'] ?? null;

        if ($claimantId) {
            CaseParty::updateOrCreate(
                [
                    'court_case_id' => $courtCase->id,
                    'role' => 'claimant',
                ],
                [
                    'person_id' => $claimantId,
                ]
            );
        }

        if ($defendantId) {
            CaseParty::updateOrCreate(
                [
                    'court_case_id' => $courtCase->id,
                    'role' => 'defendant',
                ],
                [
                    'person_id' => $defendantId,
                ]
            );
        }
    }

    public function provisionDocuments(CourtCase $courtCase): array
    {
        try {
            $nextcloud = app(NextcloudService::class);

            $nextcloud->ensureCaseFolderExists($courtCase);
            $nextcloud->syncCaseMetadata($courtCase);

            return [
                'ok' => true,
                'message' => 'Nouveau dossier créé avec succès.',
            ];
        } catch (Throwable $e) {
            report($e);

            return [
                'ok' => false,
                'message' => 'Dossier créé, mais la création/synchronisation Nextcloud a échoué.',
            ];
        }
    }
}