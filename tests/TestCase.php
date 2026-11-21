<?php

namespace Tests;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Roles and permissions are needed by every feature test. Seeding
        // here keeps tests independent from the demo data seeder.
        $this->seed(RolePermissionSeeder::class);
    }
}
