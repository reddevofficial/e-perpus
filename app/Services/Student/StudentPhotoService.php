<?php

namespace App\Services\Student;

use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Fetches the student photo from the attendance website (ICT Project) library
 * API — the only field E-Perpus cannot read from the shared database cheaply,
 * and the reason this one HTTP call exists at all.
 *
 * Contract (see ICT Project `docs/API-SKENDA-LIBRARY.md`):
 *   GET {base_url}/students/{uuid}   Authorization: Bearer <token>
 *   → { "success": true, "data": { "photo_url": "https://…/storage/murid/….png" } }
 *
 * Rules:
 *  - Disabled unless a base URL *and* a token are configured.
 *  - Read-only GET, short timeout, never retried in the request path.
 *  - Failures are logged and swallowed: a missing photo must never break a page.
 *  - The answer (including "no photo") is cached so browsing the profile does
 *    not hammer the attendance website.
 */
class StudentPhotoService
{
    /** @var array<string, string|null> Request-level memo so layout + page share one lookup. */
    private array $resolved = [];

    /**
     * Photo URL of the signed-in student, used by the header chip. Reads the
     * relative path from the attendance database once, then keeps it in memory.
     */
    public function forUser(User $user): ?string
    {
        $uuid = strtolower(trim((string) $user->student_uuid));

        if ($uuid === '') {
            return null;
        }

        if (array_key_exists($uuid, $this->resolved)) {
            return $this->resolved[$uuid];
        }

        $photoPath = null;

        try {
            $photoPath = app(StudentLookupService::class)->findOrNull($uuid)?->photoPath;
        } catch (Throwable) {
            $photoPath = null;
        }

        return $this->resolved[$uuid] = $this->urlFor($uuid, $user->nipd, $photoPath);
    }

    public function urlFor(?string $studentUuid, ?string $nipd = null, ?string $photoPath = null): ?string
    {
        // Preferred: the path already read from the attendance database plus the
        // configured public host — no HTTP call, no token.
        $direct = $this->fromPhotoPath($photoPath);

        if ($direct !== null) {
            return $direct;
        }

        $uuid = strtolower(trim((string) $studentUuid));

        if ($uuid === '') {
            return null;
        }

        if (! $this->apiEnabled()) {
            return null;
        }

        $cacheKey = "absensi:photo:{$uuid}";
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && array_key_exists('url', $cached)) {
            return $cached['url'];
        }

        $url = $this->fetch($uuid, $nipd);

        // A missing photo is a normal state (many students never upload one), so
        // it is cached briefly; a transport failure is not cached at all.
        if ($url !== null) {
            Cache::put($cacheKey, ['url' => $url], $this->ttl());
        } else {
            Cache::put($cacheKey, ['url' => null], min($this->ttl(), 300));
        }

        return $url;
    }

    public function enabled(): bool
    {
        return filled(config('absensi.photo_base_url')) || $this->apiEnabled();
    }

    public function apiEnabled(): bool
    {
        return (bool) config('absensi.api.enabled', false)
            && filled(config('absensi.api.base_url'))
            && filled(config('absensi.api.token'));
    }

    /**
     * `murid.image_path` → absolute URL on the attendance website's public disk.
     * Values that already are absolute URLs are kept, and only http(s) survive.
     */
    private function fromPhotoPath(?string $photoPath): ?string
    {
        $path = trim((string) $photoPath);

        if ($path === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $path) === 1) {
            return $this->sanitise($path);
        }

        $base = rtrim((string) config('absensi.photo_base_url'), '/');

        if ($base === '' || preg_match('#^https?://#i', $base) !== 1) {
            return null;
        }

        foreach (['storage/', 'public/'] as $prefix) {
            if (str_starts_with(ltrim($path, '/'), $prefix)) {
                $path = substr(ltrim($path, '/'), strlen($prefix));
            }
        }

        $path = ltrim($path, '/');

        return $path === '' ? null : $this->sanitise("{$base}/storage/{$path}");
    }

    /**
     * Forget the cached answer (used by tests and by a future "refresh photo").
     */
    public function forget(?string $studentUuid): void
    {
        $uuid = strtolower(trim((string) $studentUuid));

        if ($uuid !== '') {
            Cache::forget("absensi:photo:{$uuid}");
        }
    }

    private function fetch(string $uuid, ?string $nipd): ?string
    {
        $baseUrl = rtrim((string) config('absensi.api.base_url'), '/');

        try {
            $response = $this->request("{$baseUrl}/students/{$uuid}");

            // Older attendance installations only expose the NIS lookup; fall
            // back to it once when the UUID route is not found.
            if ($response->status() === 404 && filled($nipd)) {
                $response = $this->request($baseUrl.'/students/by-nis/'.rawurlencode((string) $nipd));
            }

            if (! $response->successful()) {
                Log::warning('Attendance photo API returned an error', [
                    'uuid' => $uuid,
                    'status' => $response->status(),
                ]);

                return null;
            }

            $photo = $response->json('data.photo_url');

            return $this->sanitise(is_string($photo) ? $photo : null);
        } catch (Throwable $e) {
            Log::warning('Attendance photo API request failed', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function request(string $url): Response
    {
        return Http::withToken((string) config('absensi.api.token'))
            ->acceptJson()
            ->timeout(max(1, (int) config('absensi.api.timeout', 4)))
            ->get($url);
    }

    /**
     * Only absolute http(s) URLs survive, so a broken or hostile API answer can
     * never inject a `javascript:`/`data:` URL into the profile page.
     */
    private function sanitise(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        return $url;
    }

    private function ttl(): int
    {
        return max(60, (int) config('absensi.api.cache_ttl', 21600));
    }
}
