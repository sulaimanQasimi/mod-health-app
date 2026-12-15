<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'section_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('section_id')->nullable()->change();
            });
        }

        if (Schema::hasTable('medicines') && ! Schema::hasColumn('medicines', 'min_stock_units')) {
            Schema::table('medicines', function (Blueprint $table) {
                $table->unsignedInteger('min_stock_units')->default(10)->after('units_per_pack');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('medicines') && Schema::hasColumn('medicines', 'min_stock_units')) {
            Schema::table('medicines', function (Blueprint $table) {
                $table->dropColumn('min_stock_units');
            });
        }
    }
};