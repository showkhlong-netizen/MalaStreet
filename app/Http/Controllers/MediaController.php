<?php

namespace App\Http\Controllers;

use App\Models\UploadedMedia;
use App\Services\TenantDatabaseManager;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    public function show(string $path): Response
    {
        return $this->serveFromKey($path);
    }

    public function customIngredient(string $filename): Response
    {
        $publicFile = public_path('assets/ingredients/custom/' . $filename);
        if (is_file($publicFile)) {
            return response()->file($publicFile);
        }

        return $this->serveFromKey('assets/ingredients/custom/' . $filename);
    }

    public function uploadFallback(string $folder, string $filename): Response
    {
        $publicFile = public_path("uploads/{$folder}/{$filename}");
        if (is_file($publicFile)) {
            return response()->file($publicFile);
        }

        return $this->serveFromKey("uploads/{$folder}/{$filename}");
    }

    private function serveFromKey(string $rawPath): Response
    {
        $safePath = ltrim(str_replace(['..', '\\'], ['', '/'], $rawPath), '/');
        $cachePath = storage_path('app/media_cache/' . $safePath);

        if (!is_file($cachePath)) {
            $media = UploadedMedia::findByKey($safePath);
            if ((!$media || empty($media->data_base64)) && TenantDatabaseManager::isTenantActive()) {
                $media = UploadedMedia::findByKey($safePath, TenantDatabaseManager::centralConnectionName());
            }
            if (!$media || empty($media->data_base64)) {
                abort(404);
            }

            $binary = base64_decode($media->data_base64, true);
            if ($binary === false) {
                $binary = base64_decode($media->data_base64);
            }
            if ($binary === false) {
                abort(404);
            }

            // Re-warm container disk cache after redeploy/restart so BinaryFileResponse supports HTTP Range (video seeking/iOS Safari)
            $cacheDir = dirname($cachePath);
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0775, true);
            }
            @file_put_contents($cachePath, $binary);
        }

        $ext = strtolower(pathinfo($safePath, PATHINFO_EXTENSION));
        $mimeMap = [
            'mp4' => 'video/mp4',
            'm4v' => 'video/mp4',
            'webm' => 'video/webm',
            'mov' => 'video/quicktime',
            '3gp' => 'video/3gpp',
            'ogg' => 'video/ogg',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        ];
        $headers = [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'Accept-Ranges' => 'bytes',
        ];
        if (isset($mimeMap[$ext])) {
            $headers['Content-Type'] = $mimeMap[$ext];
        }
        $isDownload = request()->boolean('download');
        if ($isDownload) {
            $dlName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($safePath)) ?: ('media.' . ($ext ?: 'bin'));
            return response()->download($cachePath, $dlName, $headers);
        }

        return response()->file($cachePath, $headers);
    }
}
