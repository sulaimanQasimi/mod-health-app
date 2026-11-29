<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasDepotId = Schema::hasColumn('pharmacy_fulfillments', 'depot_id');
        $hasDepotRequestId = Schema::hasColumn('pharmacy_fulfillments', 'depot_request_id');

        if ($hasDepotId && $hasDepotRequestId) {
            return;
        }

        Schema::table('pharmacy_fulfillments', function (Blueprint $table) use ($hasDepotId, $hasDepotRequestId) {
            if (! $hasDepotId) {
                $table->foreignId('depot_id')->nullable()->after('pharmacy_id')->constrained('depots')->nullOnDelete();
            }

            if (! $hasDepotRequestId) {
                $table->foreignId('depot_request_id')->nullable()->after('depot_id')->constrained('depot_requests')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pharmacy_fulfillments', function (Blueprint $table) {
            if (Schema::hasColumn('pharmacy_fulfillments', 'depot_request_id')) {
                $table->dropConstrainedForeignId('depot_request_id');
            }

            if (Schema::hasColumn('pharmacy_fulfillments', 'depot_id')) {
                $table->dropConstrainedForeignId('depot_id');
            }
        });
    }
};
