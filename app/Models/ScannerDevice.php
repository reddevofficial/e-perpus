<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ScannerDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'pairing_code_hash',
        'location',
        'is_active',
        'last_seen_at',
        'last_ip',
        'created_by',
    ];

    protected $hidden = [
        'pairing_code_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public static function generateCode(): string
    {
        return 'TAB-'.strtoupper(Str::random(6));
    }

    /** Six digit numeric pairing code, shown once to the librarian. */
    public static function generatePairingCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function markSeen(?string $ip = null): void
    {
        $this->forceFill([
            'last_seen_at' => now(),
            'last_ip' => $ip,
        ])->saveQuietly();
    }

    public function verifyPairingCode(string $code): bool
    {
        return password_verify($code, $this->pairing_code_hash);
    }
}
