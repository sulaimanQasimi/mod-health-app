<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Registers the permission protecting the general report page.
 *
 * Run once (safe to re-run):
 *   php artisan db:seed --class=GeneralReportPermissionSeeder
 */
class GeneralReportPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'show-general-report',
            'guard_name' => 'web',
        ], [
            'name_dr' => 'نمایش گزارش عمومی',
            'name_pa' => null,
        ]);

        // The first role is the administrator role in this project's seeders.
        Role::query()->find(1)?->givePermissionTo($permission);

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
