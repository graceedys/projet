<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourtCase;
use App\Services\Nextcloud\CaseFolderProvisioner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NextcloudController extends Controller
{
    public function reprovision(CourtCase $courtCase, CaseFolderProvisioner $provisioner): JsonResponse
    {
        return response()->json(['data' => $provisioner->provision($courtCase)]);
    }

    public function registerDocument(Request $request, CourtCase $courtCase, CaseFolderProvisioner $provisioner): JsonResponse
    {
        $payload = $request->validate([
            'document_type' => ['required', 'string'],
            'title' => ['required', 'string'],
            'file_name' => ['required', 'string'],
            'mime_type' => ['nullable', 'string'],
            'nextcloud_path' => ['required', 'string'],
            'nextcloud_share_url' => ['nullable', 'string'],
            'version_number' => ['nullable', 'integer', 'min:1'],
            'is_final' => ['nullable', 'boolean'],
        ]);

        $document = $provisioner->registerDocument($courtCase, array_merge($payload, [
            'uploaded_by' => optional($request->user())->id,
            'uploaded_at' => now(),
        ]));

        return response()->json(['data' => $document], 201);
    }
}
