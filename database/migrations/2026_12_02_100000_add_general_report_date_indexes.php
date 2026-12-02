<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the general report date and branch filters.
 *
 * The report filters every widget by created_at (date range) and branch_id.
 * These tables had no index on those columns, so each search scanned the table.
 */
return new class extends Migration
{
    /**
     * @var array<string, list<array{columns: list<string>, name: string}>>
     */
    private array $indexes = [
        'hospitalizations' => [
            ['columns' => ['created_at'], 'name' => 'hospitalizations_created_at_index'],
            ['columns' => ['branch_id', 'created_at'], 'name' => 'hospitalizations_branch_created_at_index'],
        ],
        'under_reviews' => [
            ['columns' => ['created_at'], 'name' => 'under_reviews_created_at_index'],
            ['columns' => ['branch_id', 'created_at'], 'name' => 'under_reviews_branch_created_at_index'],
        ],
        'i_c_u_s' => [
            ['columns' => ['created_at'], 'name' => 'i_c_u_s_created_at_index'],
            ['columns' => ['branch_id', 'created_at'], 'name' => 'i_c_u_s_branch_created_at_index'],
        ],
        'anesthesias' => [
            ['columns' => ['created_at'], 'name' => 'anesthesias_created_at_index'],
            ['columns' => ['branch_id', 'created_at'], 'name' => 'anesthesias_branch_created_at_index'],
        ],
        'prescriptions' => [
            ['columns' => ['created_at'], 'name' => 'prescriptions_created_at_index'],
            ['columns' => ['branch_id', 'created_at'], 'name' => 'prescriptions_branch_created_at_index'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            $this->addIndexes($table, $indexes);
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            $this->dropIndexes($table, array_column($indexes, 'name'));
        }
    }

    /**
     * @param  list<array{columns: list<string>, name: string}>  $indexes
     */
    private function addIndexes(string $table, array $indexes): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $indexes) {
            foreach ($indexes as $index) {
                if ($this->indexExists($table, $index['name'])) {
                    continue;
                }

                $missingColumn = collect($index['columns'])
                    ->first(fn (string $column) => ! Schema::hasColumn($table, $column));

                if ($missingColumn !== null) {
                    continue;
                }

                $blueprint->index($index['columns'], $index['name']);
            }
        });
    }

    /**
     * @param  list<string>  $names
     */
    private function dropIndexes(string $table, array $names): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $names) {
            foreach ($names as $name) {
                if ($this->indexExists($table, $name)) {
                    $blueprint->dropIndex($name);
                }
            }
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
