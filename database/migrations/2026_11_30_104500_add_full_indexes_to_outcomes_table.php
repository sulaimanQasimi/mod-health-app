<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Composite indexes for outcomes list/report/stock queries (include deleted_at for SoftDeletes).
     */
    public function up(): void
    {
        $this->addIndex('outcomes', ['pharmacy_id', 'deleted_at', 'outcome_date'], 'outcomes_pharmacy_deleted_date_index');
        $this->addIndex('outcomes', ['pharmacy_id', 'medicine_id', 'deleted_at'], 'outcomes_pharmacy_medicine_deleted_index');
        $this->addIndex('outcomes', ['medicine_id', 'deleted_at', 'outcome_date'], 'outcomes_medicine_deleted_date_index');
        $this->addIndex('outcomes', ['outcome_type', 'deleted_at', 'outcome_date'], 'outcomes_type_deleted_date_index');
        $this->addIndex('outcomes', ['pharmacy_id', 'outcome_type', 'deleted_at'], 'outcomes_pharmacy_type_deleted_index');
        $this->addIndex('outcomes', ['outcome_date', 'deleted_at'], 'outcomes_date_deleted_index');
        $this->addIndex('outcomes', ['prescription_item_id', 'deleted_at'], 'outcomes_prescription_item_deleted_index');
        $this->addIndex('outcomes', ['patient_id', 'deleted_at'], 'outcomes_patient_deleted_index');
        $this->addIndex('outcomes', ['doctor_id', 'deleted_at'], 'outcomes_doctor_deleted_index');
        $this->addIndex('outcomes', ['created_by', 'deleted_at'], 'outcomes_created_by_deleted_index');
        $this->addIndex('outcomes', ['batch_number', 'deleted_at'], 'outcomes_batch_deleted_index');
    }

    public function down(): void
    {
        $this->dropIndex('outcomes', 'outcomes_pharmacy_deleted_date_index');
        $this->dropIndex('outcomes', 'outcomes_pharmacy_medicine_deleted_index');
        $this->dropIndex('outcomes', 'outcomes_medicine_deleted_date_index');
        $this->dropIndex('outcomes', 'outcomes_type_deleted_date_index');
        $this->dropIndex('outcomes', 'outcomes_pharmacy_type_deleted_index');
        $this->dropIndex('outcomes', 'outcomes_date_deleted_index');
        $this->dropIndex('outcomes', 'outcomes_prescription_item_deleted_index');
        $this->dropIndex('outcomes', 'outcomes_patient_deleted_index');
        $this->dropIndex('outcomes', 'outcomes_doctor_deleted_index');
        $this->dropIndex('outcomes', 'outcomes_created_by_deleted_index');
        $this->dropIndex('outcomes', 'outcomes_batch_deleted_index');
    }

    private function addIndex(string $table, array $columns, string $name): void
    {
        if (! Schema::hasTable($table) || $this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
            $blueprint->index($columns, $name);
        });
    }

    private function dropIndex(string $table, string $name): void
    {
        if (! Schema::hasTable($table) || ! $this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($name) {
            $blueprint->dropIndex($name);
        });
    }

    private function indexExists(string $table, string $name): bool
    {
        $database = DB::getDatabaseName();
        $row = DB::selectOne(
            'SELECT COUNT(1) AS cnt FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?',
            [$database, $table, $name]
        );

        return ((int) ($row->cnt ?? 0)) > 0;
    }
};
