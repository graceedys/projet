<?php

namespace App\Services\Nextcloud;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class NextcloudClient
{
    public function mkcol(string $path): void
    {
        $response = Http::withBasicAuth($this->username(), $this->password())
            ->withOptions(['verify' => $this->verifySsl()])
            ->send('MKCOL', $this->webdavUrl($path));

        if (!in_array($response->status(), [201, 405], true)) {
            throw new RuntimeException('Échec création dossier Nextcloud: ' . $response->status() . ' - ' . $response->body());
        }
    }

    public function createPublicShare(string $path): array
    {
        $response = Http::withBasicAuth($this->username(), $this->password())
            ->withHeaders(['OCS-APIRequest' => 'true', 'Accept' => 'application/json'])
            ->asForm()
            ->withOptions(['verify' => $this->verifySsl()])
            ->post(rtrim(config('nextcloud.share_api_base_url'), '/') . '/shares', [
                'path' => $path,
                'shareType' => 3,
                'permissions' => 1,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Échec création partage OCS: ' . $response->status() . ' - ' . $response->body());
        }

        return $response->json();
    }

    public function propPatchMetadata(string $path, array $metadata): void
    {
        $props = '';
        foreach ($metadata as $key => $value) {
            $escapedKey = htmlspecialchars((string) $key, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $escapedValue = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $props .= "<nc:{$escapedKey}>{$escapedValue}</nc:{$escapedKey}>";
        }

        $xml = '<?xml version="1.0"?>'
            . '<d:propertyupdate xmlns:d="DAV:" xmlns:nc="http://nextcloud.org/ns">'
            . '<d:set><d:prop>' . $props . '</d:prop></d:set>'
            . '</d:propertyupdate>';

        $response = Http::withBasicAuth($this->username(), $this->password())
            ->withHeaders(['Content-Type' => 'application/xml; charset=utf-8'])
            ->withOptions(['verify' => $this->verifySsl()])
            ->send('PROPPATCH', $this->webdavUrl($path), ['body' => $xml]);

        if (!in_array($response->status(), [207, 200], true)) {
            throw new RuntimeException('Échec PROPPATCH métadonnées: ' . $response->status() . ' - ' . $response->body());
        }
    }

    public function onlyOfficeEditUrl(string $relativePath): string
    {
        return rtrim(config('nextcloud.web_base_url'), '/') . '/apps/files/?dir=' . urlencode(dirname($relativePath)) . '&scrollto=' . urlencode(basename($relativePath));
    }

    private function webdavUrl(string $path): string
    {
        return rtrim(config('nextcloud.webdav_base_url'), '/') . '/' . ltrim($path, '/');
    }
    private function username(): string { return (string) config('nextcloud.username'); }
    private function password(): string { return (string) config('nextcloud.password'); }
    private function verifySsl(): bool { return (bool) config('nextcloud.verify_ssl'); }
}
