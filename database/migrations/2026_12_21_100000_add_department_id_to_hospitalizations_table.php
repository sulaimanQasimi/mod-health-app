<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hospitalizations')) {
            return;
        }

        Schema::table('hospitalizations', function (Blueprint $table) {
            if (! Schema::hasColumn('hospitalizations', 'department_id')) {
                $table->unsignedBigInteger('department_id')->nullable()->after('appointment_id');
                $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
                $table->index('department_id');
            }
        });

        if (Schema::hasTable('appointments')) {
            // Fill from the linked appointment department.
            DB::statement('
                UPDATE hospitalizations AS h
                INNER JOIN appointments AS a ON a.id = h.appointment_id
                SET h.department_id = a.department_id
                WHERE h.department_id IS NULL
                  AND a.department_id IS NOT NULL
            ');
        }

        if (Schema::hasTable('rooms')) {
            // Fallback to the room department when the appointment has none.
            DB::statement('
                UPDATE hospitalizations AS h
                INNER JOIN rooms AS r ON r.id = h.room_id
                SET h.department_id = r.department_id
                WHERE h.department_id IS NULL
                  AND r.department_id IS NOT NULL
            ');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hospitalizations') || ! Schema::hasColumn('hospitalizations', 'department_id')) {
            return;
        }

        Schema::table('hospitalizations', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
        });
    }
};
