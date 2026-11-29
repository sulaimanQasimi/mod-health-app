<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('depots', 'pharmacy_id')) {
            return;
        }

        Schema::table('depots', function (Blueprint $table) {
            if ($this->indexExists('depots', 'depots_pharmacy_id_index')) {
                $table->dropIndex('depots_pharmacy_id_index');
            }

            $table->dropColumn('pharmacy_id');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('depots', 'pharmacy_id')) {
            return;
        }

        Schema::table('depots', function (Blueprint $table) {
            $table->unsignedBigInteger('pharmacy_id')->nullable()->after('branch_id');
            $table->index('pharmacy_id', 'depots_pharmacy_id_index');
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'mysql') {
            $result = $connection->select(
                'SHOW INDEX FROM '.$connection->getTablePrefix().$table.' WHERE Key_name = ?',
                [$index]
            );

            return count($result) > 0;
        }

        if ($driver === 'pgsql') {
            $result = $connection->select(
                'SELECT 1 FROM pg_indexes WHERE tablename = ? AND indexname = ?',
                [$table, $index]
            );

            return count($result) > 0;
        }

        if ($driver === 'sqlite') {
            $result = $connection->select("PRAGMA index_list('{$table}')");

            foreach ($result as $row) {
                if (($row->name ?? null) === $index) {
                    return true;
                }
            }

            return false;
        }

        return false;
    }
};
