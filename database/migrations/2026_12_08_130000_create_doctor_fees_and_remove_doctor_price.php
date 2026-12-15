<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('doctor_fees')) {
            Schema::create('doctor_fees', function (Blueprint $table) {
                $table->id();
                $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
                $table->string('operation_type', 64);
                $table->decimal('fee', 12, 2)->default(0);
                $table->timestamps();

                $table->unique(['doctor_id', 'operation_type'], 'doctor_fees_doctor_operation_unique');
            });
        }

        if (Schema::hasTable('doctors') && Schema::hasColumn('doctors', 'price')) {
            DB::table('doctors')
                ->select(['id', 'price'])
                ->orderBy('id')
                ->chunkById(200, function ($rows) {
                    $now = now();
                    foreach ($rows as $row) {
                        $price = (float) ($row->price ?? 0);
                        if ($price <= 0) {
                            continue;
                        }

                        DB::table('doctor_fees')->updateOrInsert(
                            [
                                'doctor_id' => $row->id,
                                'operation_type' => 'OPD',
                            ],
                            [
                                'fee' => $price,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]
                        );
                    }
                });

            Schema::table('doctors', function (Blueprint $table) {
                $table->dropColumn('price');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('doctors')) {
            return;
        }

        if (! Schema::hasColumn('doctors', 'price')) {
            Schema::table('doctors', function (Blueprint $table) {
                $table->decimal('price', 12, 2)->default(0)->after('department_id');
            });

            if (Schema::hasTable('doctor_fees')) {
                DB::table('doctor_fees')
                    ->where('operation_type', 'OPD')
                    ->orderBy('id')
                    ->chunkById(200, function ($rows) {
                        foreach ($rows as $row) {
                            DB::table('doctors')
                                ->where('id', $row->doctor_id)
                                ->update(['price' => $row->fee]);
                        }
                    });
            }
        }

        Schema::dropIfExists('doctor_fees');
    }
};