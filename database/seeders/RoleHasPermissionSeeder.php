<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Legacy ID-based role_has_permissions seeder.
 * Permission grants are now handled entirely by PermissionSeeder.
 */
class RoleHasPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // no-op — see PermissionSeeder
    }
}
