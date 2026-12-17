<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\Contracts\EventRepository;
use App\Services\UploadService;

final class MediaController
{
    public function __construct(
        private readonly EventRepository $events,
        private readonly UploadService $uploads,
    ) {
    }

    public function poster(Request $request): Response
    {
        return $this->serve($request, 'poster');
    }

    public function guidebook(Request $request): Response
    {
        return $this->serve($request, 'guidebook');
    }

    private function serve(Request $request, string $kind): Response
    {
        $route = (array) $request->attribute('route', []);
        $event = $this->events->findById((int) ($route['event'] ?? 0));
        $path = trim((string) ($event[$kind . '_path'] ?? ''));
        $user = auth_user();
        $role = is_array($user) ? (string) ($user['role'] ?? '') : '';
        $admin = $role === 'admin';
        $isOwner = false;

        if (is_array($user) && $event !== null) {
            $isOwner = ((int) ($event['provider_user_id'] ?? 0) === (int) ($user['id'] ?? 0));
        }

        if ($event === null || $path === '') {
            throw HttpException::notFound();
        }

        if (! $admin && ! $isOwner && (($event['status'] ?? '') !== 'approved' || ($event['archived_at'] ?? null) !== null)) {
            throw HttpException::notFound();
        }

        $absolute = $this->resolveFilePath($path);

        if ($absolute === null || ! is_file($absolute) || ! is_readable($absolute)) {
            throw HttpException::notFound();
        }

        $mime = $this->detectMime($absolute, $kind);
        $content = file_get_contents($absolute);
        if ($content === false) {
            throw HttpException::notFound();
        }

        $filename = $kind === 'guidebook' ? 'panduan-' . $event['slug'] . '.pdf' : 'poster-' . $event['slug'];

        return new Response($content, 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) strlen($content),
            'Content-Disposition' => 'inline; filename="' . str_replace('"', '', $filename) . '"',
            'Cache-Control' => 'private, max-age=3600',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    private function resolveFilePath(string $path): ?string
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        if ($normalized === '' || str_contains($normalized, '..')) {
            return null;
        }

        // 1. Coba lewat UploadService bawaan (storage/uploads/...)
        try {
            $fromService = $this->uploads->absolutePath($normalized);
            if ($fromService !== null && is_file($fromService)) {
                return $fromService;
            }
        } catch (\Throwable) {
            // Lanjut ke fallback folder
        }

        $root = dirname(__DIR__, 4);
        $candidates = [
            $root . '/storage/' . $normalized,
            $root . '/storage/uploads/' . $normalized,
            $root . '/public/' . $normalized,
            $root . '/' . $normalized,
        ];

        $allowedBases = array_filter([
            realpath($root . '/storage/uploads'),
            realpath($root . '/public/uploads'),
            realpath($root . '/public/assets/img/posters'),
        ]);

        foreach ($candidates as $candidate) {
            $real = realpath($candidate);
            if ($real === false || ! is_file($real)) {
                continue;
            }
            foreach ($allowedBases as $base) {
                if (str_starts_with($real, $base . DIRECTORY_SEPARATOR)) {
                    return $real;
                }
            }
        }

        return null;
    }

    private function detectMime(string $absolute, string $kind): string
    {
        try {
            $mime = $this->uploads->mime($absolute);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        } catch (\Throwable) {
        }

        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->file($absolute);
            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        }

        $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            default => $kind === 'guidebook' ? 'application/pdf' : 'application/octet-stream',
        };
    }
}
