<?php

namespace App\Policies;

use App\Models\ScannerDevice;
use App\Models\User;

class ScannerDevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('scanner_devices.view');
    }

    public function view(User $user, ScannerDevice $device): bool
    {
        return $user->can('scanner_devices.view');
    }

    public function create(User $user): bool
    {
        return $user->can('scanner_devices.create');
    }

    public function update(User $user, ScannerDevice $device): bool
    {
        return $user->can('scanner_devices.update');
    }

    public function delete(User $user, ScannerDevice $device): bool
    {
        return $user->can('scanner_devices.delete');
    }
}
