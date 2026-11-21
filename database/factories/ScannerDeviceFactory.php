<?php

namespace Database\Factories;

use App\Models\ScannerDevice;
use Illuminate\Database\Eloquent\Factories\Factory;

class ScannerDeviceFactory extends Factory
{
    protected $model = ScannerDevice::class;

    public function definition(): array
    {
        return [
            'name' => 'Library Tablet '.fake()->numberBetween(1, 20),
            'code' => 'TAB-'.strtoupper(fake()->unique()->bothify('??####')),
            'pairing_code_hash' => bcrypt('123456'),
            'location' => 'Library Desk',
            'is_active' => true,
        ];
    }
}
