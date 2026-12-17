<?php

namespace App\Models;

use App\Models\Concerns\HasTrash;
use App\Support\Roles;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, HasTrash, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'last_login_at',
        'student_uuid',
        'nipd',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Only active library staff may enter the admin panel. Student accounts
     * are self-service only and never see the staff panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active
            && ! $this->hasRole(Roles::Student)
            && $this->hasAnyRole(Roles::ALL);
    }

    public function isStudent(): bool
    {
        return $this->hasRole(Roles::Student);
    }

    public function isAdministrator(): bool
    {
        return $this->hasRole(Roles::Administrator);
    }

    public function isLibrarian(): bool
    {
        return $this->hasRole(Roles::Librarian);
    }

    public function trashBlocker(): ?string
    {
        if (auth()->id() === $this->getKey()) {
            return __('panel.trash.own_account');
        }

        $borrowed = blank($this->student_uuid) ? 0 : LoanItem::query()
            ->whereNull('returned_at')
            ->whereHas('loan', fn (Builder $query) => $query->where('student_uuid', $this->student_uuid))
            ->count();

        return $borrowed > 0 ? __('panel.trash.student_has_loans', ['count' => $borrowed]) : null;
    }

    /** Loans and returns name the staff member who handled them. */
    public function purgeBlocker(): ?string
    {
        $handledLoans = $this->loans()->exists()
            || BookReturn::query()->where('processed_by', $this->getKey())->exists();

        return $handledLoans ? __('panel.trash.staff_has_history') : null;
    }

    public function loans()
    {
        return $this->hasMany(Loan::class, 'staff_id');
    }
}
