<?php

namespace App\Services\Nextcloud;

use App\Models\CourtCase;

class CaseFolderProvisioner
{
    public function __construct(
        private readonly NextcloudClient $client,
        private readonly CaseMetadataMapper $metadataMapper,
    ) {}

    public function provision(CourtCase $courtCase): CourtCase
    {
        $relativeRoot = $this->relativeCaseFolder($courtCase);

        foreach ([
            $relativeRoot,
            $relativeRoot . '/01_Requete',
            $relativeRoot . '/02_Memoires',
            $relativeRoot . '/03_Rapport',
            $relativeRoot . '/04_Projet_Arret',
            $relativeRoot . '/05_Avis_Parquet',
            $relativeRoot . '/06_Decision',
        ] as $folder) {
            $this->client->mkcol($folder);
        }

        try {
            $this->client->propPatchMetadata($relativeRoot, $this->metadataMapper->forCase($courtCase));
        } catch (\Throwable $e) {}

        $share = $this->client->createPublicShare($relativeRoot);
        $courtCase->nextcloud_folder_path = $relativeRoot;
        $courtCase->nextcloud_share_url = data_get($share, 'ocs.data.url') ?? data_get($share, 'ocs.data.token');
        $courtCase->save();

        return $courtCase->refresh();
    }

    public function relativeCaseFolder(CourtCase $courtCase): string
    {
        $base = trim((string) config('nextcloud.base_folder'), '/');
        $year = $courtCase->year;
        $chamberCode = $courtCase->chamber?->code ?? 'UNK';
        return "{$base}/Dossiers/{$year}/{$chamberCode}/{$courtCase->case_number}";
    }
}
