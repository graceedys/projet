<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourtCase;
use App\Services\Nextcloud\CaseFolderProvisioner;
use App\Services\Workflow\NextcloudWorkflowHookService;
use Illuminate\Http\JsonResponse;

class NextcloudWorkflowController extends Controller
{
    public function __construct(
        private readonly CaseFolderProvisioner $provisioner,
        private readonly NextcloudWorkflowHookService $workflowHookService,
    ) {}

    public function reprovision(CourtCase $courtCase): JsonResponse
    {
        $case = $this->provisioner->provision($courtCase);

        return response()->json([
            'message' => 'Dossier Nextcloud provisionné',
            'data' => [
                'nextcloud_folder_path' => $case->nextcloud_folder_path,
                'nextcloud_share_url' => $case->nextcloud_share_url,
            ],
        ]);
    }

    public function syncCaseMetadata(CourtCase $courtCase): JsonResponse
    {
        $this->workflowHookService->onCaseStatusChanged($courtCase->fresh());
        return response()->json(['message' => 'Métadonnées synchronisées']);
    }
}
