<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_items', 'company_price')) {
                $table->decimal('company_price', 12, 2)->default(0)->after('purchase_price');
            }
            if (! Schema::hasColumn('purchase_items', 'discount_percent')) {
                $table->decimal('discount_percent', 5, 2)->default(0)->after('company_price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_items', 'discount_percent')) {
                $table->dropColumn('discount_percent');
            }
            if (Schema::hasColumn('purchase_items', 'company_price')) {
                $table->dropColumn('company_price');
            }
        });
    }
};
