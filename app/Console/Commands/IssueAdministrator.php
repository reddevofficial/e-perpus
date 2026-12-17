<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

use function Laravel\Prompts\password as promptPassword;
use function Laravel\Prompts\text;

/**
 * Creates or promotes an administrator without the demo seeder.
 *
 * Intended for the first production account and for recovery when the only
 * administrator is locked out.
 */
class IssueAdministrator extends Command
{
    protected $signature = 'library:issue-admin
        {email? : Existing or new staff email address}
        {--name= : Display name for a new account}
        {--password= : Password (omit to be prompted securely)}';

    protected $description = 'Create or promote an active administrator account';

    public function handle(): int
    {
        $email = $this->argument('email') ?: text(
            label: 'Email address',
            required: true,
            validate: fn (string $value) => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.',
        );

        $validator = Validator::make(['email' => $email], ['email' => ['required', 'email']]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('email'));

            return self::FAILURE;
        }

        $user = User::withTrashed()->where('email', $email)->first();
        $isNew = $user === null;

        if ($isNew) {
            $name = $this->option('name') ?: text(
                label: 'Full name',
                default: Str::headline(Str::before($email, '@')),
                required: true,
            );

            $password = $this->option('password') ?: promptPassword(
                label: 'Password (minimum 12 characters)',
                required: true,
                validate: fn (string $value) => strlen($value) >= 12 ? null : 'Use at least 12 characters.',
            );

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'is_active' => true,
            ]);
        }

        if ($user->trashed()) {
            $user->restore();
        }

        $user->forceFill(['is_active' => true])->save();

        Role::findOrCreate(Roles::Administrator, 'web');
        $user->syncRoles([Roles::Administrator]);

        $this->info($isNew
            ? "Administrator {$user->email} created."
            : "{$user->email} promoted to administrator and reactivated.");

        return self::SUCCESS;
    }
}
