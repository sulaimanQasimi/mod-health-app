<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('invoices', 'billing_scope')) {
                $table->string('billing_scope', 32)->default('legacy')->after('branch_id');
                $table->index(
                    ['invoiceable_type', 'invoiceable_id', 'billing_scope', 'status'],
                    'invoices_invoiceable_scope_status_index'
                );
            }
        });

        if (! Schema::hasTable('finance_counters')) {
            Schema::create('finance_counters', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id');
                $table->string('name');
                $table->string('code', 32);
                $table->boolean('is_active')->default(true);
                $table->json('allowed_scopes');
                $table->decimal('current_balance', 14, 2)->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('branch_id')->references('id')->on('branches');
                $table->unique(['branch_id', 'code'], 'fc_branch_code_unique');
            });
        }

        // A failed first run can leave this table without its index (MySQL 64-char name limit).
        if (Schema::hasTable('finance_counter_ledger_entries')) {
            Schema::drop('finance_counter_ledger_entries');
        }

        Schema::create('finance_counter_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('finance_counter_id');
            $table->string('direction', 8); // in|out
            $table->decimal('amount', 14, 2);
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('finance_counter_id', 'fc_ledger_counter_fk')->references('id')->on('finance_counters')->cascadeOnDelete();
            $table->foreign('payment_id', 'fc_ledger_payment_fk')->references('id')->on('payments')->nullOnDelete();
            $table->foreign('invoice_id', 'fc_ledger_invoice_fk')->references('id')->on('invoices')->nullOnDelete();
            $table->index(['finance_counter_id', 'created_at'], 'fc_ledger_counter_created_idx');
        });

        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'finance_counter_id')) {
                $table->unsignedBigInteger('finance_counter_id')->nullable()->after('paid_by');
                $table->foreign('finance_counter_id')->references('id')->on('finance_counters')->nullOnDelete();
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'finance_counter_id')) {
                $table->unsignedBigInteger('finance_counter_id')->nullable()->after('clinic_type');
                $table->foreign('finance_counter_id')->references('id')->on('finance_counters')->nullOnDelete();
            }
        });

        Schema::table('operation_types', function (Blueprint $table) {
            if (! Schema::hasColumn('operation_types', 'price')) {
                $table->decimal('price', 12, 2)->default(0)->after('department_id');
            }
        });

        Schema::table('rooms', function (Blueprint $table) {
            if (! Schema::hasColumn('rooms', 'daily_rate')) {
                $table->decimal('daily_rate', 12, 2)->default(0)->after('department_id');
            }
        });

        if (! Schema::hasTable('blood_component_prices')) {
            Schema::create('blood_component_prices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id');
                $table->string('component_type', 64);
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->foreign('branch_id', 'bcp_branch_fk')->references('id')->on('branches');
                $table->unique(['branch_id', 'component_type'], 'bcp_branch_component_unique');
            });
        }

        Schema::table('blood_banks', function (Blueprint $table) {
            if (! Schema::hasColumn('blood_banks', 'payment_status')) {
                $table->string('payment_status', 16)->default('unpaid')->after('status');
                $table->index('payment_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('blood_banks', function (Blueprint $table) {
            if (Schema::hasColumn('blood_banks', 'payment_status')) {
                $table->dropIndex(['payment_status']);
                $table->dropColumn('payment_status');
            }
        });

        Schema::dropIfExists('blood_component_prices');

        Schema::table('rooms', function (Blueprint $table) {
            if (Schema::hasColumn('rooms', 'daily_rate')) {
                $table->dropColumn('daily_rate');
            }
        });

        Schema::table('operation_types', function (Blueprint $table) {
            if (Schema::hasColumn('operation_types', 'price')) {
                $table->dropColumn('price');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'finance_counter_id')) {
                $table->dropForeign(['finance_counter_id']);
                $table->dropColumn('finance_counter_id');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'finance_counter_id')) {
                $table->dropForeign(['finance_counter_id']);
                $table->dropColumn('finance_counter_id');
            }
        });

        Schema::dropIfExists('finance_counter_ledger_entries');
        Schema::dropIfExists('finance_counters');

        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'billing_scope')) {
                $table->dropIndex('invoices_invoiceable_scope_status_index');
                $table->dropColumn('billing_scope');
            }
        });
    }
};