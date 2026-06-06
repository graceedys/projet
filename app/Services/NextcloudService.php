<?php

namespace App\Services;

use App\Models\CourtCase;
use Illuminate\Support\Facades\Http;

class NextcloudService
{
    protected array $matterFolders = [
        'ADMINISTRATIVE',
        'AUTRE',
        'CIVILE',
        'COMMERCIALE',
        'PENALE',
        'SOCIALE',
    ];

    protected array $caseSubFolders = [
        '01_Reception',
        '02_Distribution',
        '03_Instruction',
        '04_Audience',
        '05_Decision',
        '06_Archivage',
    ];

    public function ensureCaseFolderExists(CourtCase $courtCase): ?string
    {
        $courtCase->loadMissing([
            'legalMatter',
            'chamber',
            'reportingJudge',
            'clerk',
        ]);

        $rootFolder = rtrim(env('NEXTCLOUD_ROOT_FOLDER', '/Cours_Supreme'), '/');

        $year = $courtCase->year ?? now()->year;
        $matter = $this->normalizeMatterFolder($courtCase->legalMatter->name ?? 'AUTRE');
        //$caseNumber = $courtCase->case_number ?? ('DOSSIER-' . $courtCase->id);
        $caseFolderName = str_pad(
            (int) $courtCase->order_number,
            4,
            '0',
            STR_PAD_LEFT
        );

        $yearPath = "{$rootFolder}/{$year}";
        $matterPath = "{$yearPath}/{$matter}";
        //$casePath = "{$matterPath}/{$caseNumber}";
        $casePath = "{$matterPath}/{$caseFolderName}";

        $this->createNextcloudFolder($yearPath);

        foreach ($this->matterFolders as $matterFolder) {
            $this->createNextcloudFolder("{$yearPath}/{$matterFolder}");
        }

        $this->createNextcloudFolder($casePath);

        foreach ($this->caseSubFolders as $subFolder) {
            $this->createNextcloudFolder("{$casePath}/{$subFolder}");
        }

        $fileId = $this->getNextcloudFileId($casePath);
        $shareUrl = $this->createShare($casePath) ?: $this->buildFolderWebUrl($casePath);

        $courtCase->update([
            'nextcloud_folder_path' => $casePath,
            'nextcloud_file_id' => $fileId,
            'nextcloud_share_url' => $shareUrl,
        ]);

        return $courtCase->fresh()->nextcloud_folder_path;
    }

    public function syncCaseMetadata(CourtCase $courtCase): bool
    {
        $courtCase->loadMissing([
            'legalMatter',
            'chamber',
            'reportingJudge',
            'clerk',
            'documents',
        ]);

        $metadata = [
            'gf_numero_dossier' => $courtCase->case_number,
            'gf_matiere' => $this->mapMatter($courtCase->legalMatter->name ?? null),
            'gf_chambre' => $this->mapChamber($courtCase->chamber->name ?? null),
            'gf_juge_rapporteur' => $courtCase->reportingJudge->display_name ?? null,
            'gf_greffier' => $courtCase->clerk->display_name ?? null,
            'gf_statut' => $this->mapFolderStatus($courtCase),
            'gf_date_reception' => optional($courtCase->received_at)->format('Y-m-d'),
            'gf_date_distribution' => optional($courtCase->distribution_date)->format('Y-m-d'),
            'gf_date_instruction' => optional($courtCase->reporting_judge_assigned_at)->format('Y-m-d'),
            'gf_date_audience' => optional($courtCase->hearing_date)->format('Y-m-d'),
            'gf_date_decision' => optional($courtCase->decision_rendered_at)->format('Y-m-d'),
            'gf_date_archive' => optional($courtCase->closed_at)->format('Y-m-d'),
            'gf_confidentialite' => 'Sensible',
        ];

        logger()->info('MetaVox folder metadata prepared', [
            'court_case_id' => $courtCase->id,
            'folder' => $courtCase->nextcloud_folder_path,
            'file_id' => $courtCase->nextcloud_file_id,
            'metadata' => $metadata,
        ]);

        if ($courtCase->nextcloud_file_id) {
            $this->pushMetavoxFolderMetadata(
                (int) env('NEXTCLOUD_GROUPFOLDER_ID', 3),
                (int) $courtCase->nextcloud_file_id,
                $metadata
            );
        }

        return true;
    }

    public function pushMetavoxFolderMetadata(int $groupfolderId, int $fileId, array $metadata): bool
    {
        $url = rtrim(env('NEXTCLOUD_BASE_URL'), '/') .
            "/apps/metavox/api/groupfolders/{$groupfolderId}/files/{$fileId}/metadata";

        $response = Http::withBasicAuth(
            env('NEXTCLOUD_USERNAME'),
            env('NEXTCLOUD_PASSWORD')
        )
            ->withoutVerifying()
            ->withHeaders([
                'OCS-APIRequest' => 'true',
                'Accept' => 'application/json',
            ])
            ->post($url, [
                'metadata' => $metadata,
            ]);

        if (!$response->successful()) {
            logger()->error('MetaVox metadata sync failed', [
                'url' => $url,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        }

        return true;
    }

    protected function createNextcloudFolder(string $path): void
    {
        $url = rtrim(env('NEXTCLOUD_WEBDAV_BASE_URL'), '/') . $this->encodePath($path);

        $response = Http::withBasicAuth(
            env('NEXTCLOUD_USERNAME'),
            env('NEXTCLOUD_PASSWORD')
        )
            ->withoutVerifying()
            ->send('MKCOL', $url);

        if (!in_array($response->status(), [201, 405], true)) {
            logger()->error('Erreur creation dossier Nextcloud', [
                'path' => $path,
                'url' => $url,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }
    }

    protected function getNextcloudFileId(string $path): ?int
    {
        $url = rtrim(env('NEXTCLOUD_WEBDAV_BASE_URL'), '/') . $this->encodePath($path);

        $response = Http::withBasicAuth(
            env('NEXTCLOUD_USERNAME'),
            env('NEXTCLOUD_PASSWORD')
        )
            ->withoutVerifying()
            ->withHeaders([
                'Depth' => '0',
            ])
            ->send('PROPFIND', $url, [
                'body' => '<?xml version="1.0"?>
                    <d:propfind xmlns:d="DAV:" xmlns:oc="http://owncloud.org/ns">
                        <d:prop>
                            <oc:fileid />
                        </d:prop>
                    </d:propfind>',
            ]);

        if (!$response->successful()) {
            logger()->error('Impossible de recuperer fileId Nextcloud', [
                'path' => $path,
                'url' => $url,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        }

        if (preg_match('/<oc:fileid>(\d+)<\/oc:fileid>/', $response->body(), $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    protected function createShare(string $folderPath): ?string
    {
        $response = Http::withBasicAuth(
            env('NEXTCLOUD_USERNAME'),
            env('NEXTCLOUD_PASSWORD')
        )
            ->withoutVerifying()
            ->withHeaders([
                'OCS-APIRequest' => 'true',
                'Accept' => 'application/json',
            ])
            ->asForm()
            ->post(rtrim(env('NEXTCLOUD_SHARE_API_BASE_URL'), '/'), [
                'path' => $folderPath,
                'shareType' => 3,
                'permissions' => 31,
            ]);

        if (!$response->successful()) {
            logger()->warning('Partage Nextcloud non cree', [
                'path' => $folderPath,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        }

        $json = $response->json();

        if (isset($json['ocs']['data']['url'])) {
            return $json['ocs']['data']['url'];
        }

        $body = $response->body();

        if (preg_match('/<url>(.*?)<\/url>/', $body, $matches)) {
            return html_entity_decode($matches[1]);
        }

        return null;
    }

    protected function buildFolderWebUrl(string $folderPath): string
    {
        $baseUrl = rtrim(env('NEXTCLOUD_WEB_BASE_URL', 'http://localhost:8081'), '/');

        $encodedDir = rawurlencode($folderPath);

        return $baseUrl . '/index.php/apps/files/files?dir=' . $encodedDir;
    }

    protected function encodePath(string $path): string
    {
        return '/' . collect(explode('/', trim($path, '/')))
            ->map(fn ($part) => rawurlencode($part))
            ->implode('/');
    }

    protected function normalizeMatterFolder(?string $matter): string
    {
        $matter = mb_strtoupper(trim($matter ?? 'AUTRE'));

        return match ($matter) {
            'ADMINISTRATIVE', 'ADMINISTRATIF' => 'ADMINISTRATIVE',
            'CIVILE', 'CIVIL' => 'CIVILE',
            'COMMERCIALE', 'COMMERCIAL' => 'COMMERCIALE',
            'PENALE', 'PÉNALE', 'PENAL', 'PÉNAL' => 'PENALE',
            'SOCIALE', 'SOCIAL' => 'SOCIALE',
            default => 'AUTRE',
        };
    }

    protected function mapFolderStatus(CourtCase $courtCase): string
    {
        return match ($courtCase->current_step) {
            'reception' => 'Réception',
            'distribution' => 'Distribution',
            'instruction' => 'Instruction',
            'prosecution' => 'Instruction',
            'judgment' => $courtCase->hearing_date ? 'Audience' : 'Instruction',
            'completed' => 'Archivé',
            default => 'Réception',
        };
    }

    protected function mapMatter(?string $value): string
    {
        $folder = $this->normalizeMatterFolder($value);

        return match ($folder) {
            'ADMINISTRATIVE' => 'Administrative',
            'CIVILE' => 'Civile',
            'COMMERCIALE' => 'Commerciale',
            'PENALE' => 'Pénale',
            'SOCIALE' => 'Sociale',
            default => 'Autre',
        };
    }

    protected function mapChamber(?string $value): ?string
    {
        $allowed = [
            'Chambre administrative',
            'Chambre commerciale',
            'Chambre pénale',
            'Chambre sociale',
            'Chambre réunie',
            'Première chambre civile',
            'Deuxième chambre civile',
        ];

        return in_array($value, $allowed, true) ? $value : $value;
    }
}