<?php

namespace App\Services\Settings;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Typed key/value settings with cached reads.
 *
 * Keys use dot notation and map to the `settings` table. Missing keys fall
 * back to config/library.php so the application always has safe defaults.
 */
class SettingsService
{
    private const CACHE_KEY = 'library.settings.all';

    /** @var array<string, mixed>|null */
    private ?array $memo = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $settings = $this->all();

        if (array_key_exists($key, $settings)) {
            return $settings[$key];
        }

        return $default ?? $this->configDefault($key);
    }

    public function getInt(string $key, int $default = 0): int
    {
        return (int) $this->get($key, $default);
    }

    public function getBool(string $key, bool $default = false): bool
    {
        return filter_var($this->get($key, $default), FILTER_VALIDATE_BOOLEAN);
    }

    public function set(string $key, mixed $value): void
    {
        $type = match (true) {
            is_bool($value) => 'boolean',
            is_int($value) => 'integer',
            is_array($value) => 'json',
            default => 'string',
        };

        Setting::updateOrCreate(
            ['key' => $key],
            [
                'value' => is_array($value) ? json_encode($value) : (string) $value,
                'type' => $type,
                'group' => str_contains($key, '.') ? explode('.', $key, 2)[0] : 'general',
            ],
        );

        $this->flush();
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        return $this->memo = Cache::rememberForever(self::CACHE_KEY, function () {
            return Setting::query()
                ->get()
                ->mapWithKeys(fn (Setting $setting) => [$setting->key => $setting->typedValue()])
                ->all();
        });
    }

    public function flush(): void
    {
        $this->memo = null;
        Cache::forget(self::CACHE_KEY);
        Cache::forget('library.dashboard.stats');
    }

    /** Defaults are exposed so the settings screen can show initial values. */
    public function defaults(): array
    {
        return [
            'library.name' => config('library.name'),
            'library.school' => config('library.school'),
            'library.tagline' => config('library.tagline'),
            'borrowing.max_books_per_student' => config('library.borrowing.max_books_per_student'),
            'borrowing.loan_duration_days' => config('library.borrowing.loan_duration_days'),
            'borrowing.max_pending_requests' => config('library.borrowing.max_pending_requests'),
            'borrowing.block_when_overdue' => config('library.borrowing.block_when_overdue'),
            'borrowing.allow_multiple_copies_same_book' => config('library.borrowing.allow_multiple_copies_same_book'),
            'borrowing.pending_request_ttl_minutes' => config('library.borrowing.pending_request_ttl_minutes'),
            'scanner.scans_per_minute' => config('library.scanner.scans_per_minute'),
        ];
    }

    private function configDefault(string $key): mixed
    {
        return config('library.'.$key);
    }
}
