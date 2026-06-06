<?php

namespace App\Services\Workflow;

use App\Models\CourtCase;
use App\Services\Nextcloud\CaseFolderProvisioner;
use App\Services\Nextcloud\NextcloudClient;
use App\Services\Nextcloud\CaseMetadataMapper;

class NextcloudWorkflowHookService
{
    public function __construct(
        private readonly CaseFolderProvisioner $provisioner,
        private readonly NextcloudClient $client,
        private readonly CaseMetadataMapper $metadataMapper,
    ) {}

    public function onCaseCreated(CourtCase $courtCase): void
    {
        $this->provisioner->provision($courtCase);
    }

    public function onCaseStatusChanged(CourtCase $courtCase): void
    {
        if (!empty($courtCase->nextcloud_folder_path)) {
            $this->client->propPatchMetadata($courtCase->nextcloud_folder_path, $this->metadataMapper->forCase($courtCase));
        }
    }
}
