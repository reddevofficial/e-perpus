<?php

use App\Models\Setting;
use App\Services\Settings\SettingsService;
use Illuminate\Database\Migrations\Migration;

/**
 * Students with overdue books may keep borrowing. The rule itself stays
 * available in Pengaturan for a school that wants it back.
 */
return new class extends Migration
{
    private const KEY = 'borrowing.block_when_overdue';

    public function up(): void
    {
        // A fresh install has no row yet and takes the default from config/library.php.
        if (Setting::query()->where('key', self::KEY)->exists()) {
            app(SettingsService::class)->set(self::KEY, false);
        }
    }

    public function down(): void
    {
        if (Setting::query()->where('key', self::KEY)->exists()) {
            app(SettingsService::class)->set(self::KEY, true);
        }
    }
};
