<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->string('username', 80)->nullable()->unique()->after('email');
            $table->string('staff_code', 40)->nullable()->after('username');
            $table->string('department', 80)->nullable()->after('phone');
            $table->string('designation', 80)->nullable()->after('department');
            $table->boolean('is_company_admin')->default(false)->after('is_active');
            $table->boolean('use_custom_permissions')->default(false)->after('is_company_admin');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('settings_key_unique');
            $table->unique(['company_id', 'key'], 'uq_company_setting_key');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
        });

        Schema::table('vendors', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('vendors_vendor_code_unique');
            $table->unique(['company_id', 'vendor_code'], 'uq_company_vendor_code');
        });

        Schema::table('product_categories', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('product_categories_name_unique');
            $table->unique(['company_id', 'name'], 'uq_company_category_name');
        });

        Schema::table('units', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('units_name_unique');
            $table->dropUnique('units_short_code_unique');
            $table->unique(['company_id', 'short_code'], 'uq_company_unit_code');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('products_product_code_unique');
            $table->unique(['company_id', 'product_code'], 'uq_company_product_code');
        });

        Schema::table('transporters', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('transporters_transporter_code_unique');
            $table->unique(['company_id', 'transporter_code'], 'uq_company_transporter_code');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('vehicles_vehicle_number_unique');
            $table->unique(['company_id', 'vehicle_number'], 'uq_company_vehicle_num');
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
        });

        Schema::table('vendor_rates', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
        });

        Schema::table('transporter_rates', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->boolean('is_draft')->default(false)->after('status')->index();
            $table->dropUnique('bookings_booking_number_unique');
            $table->unique(['company_id', 'booking_number'], 'uq_company_booking_no');
        });

        Schema::table('booking_payments', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('booking_payments_receipt_number_unique');
            $table->unique(['company_id', 'receipt_number'], 'uq_company_bp_rcp');
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('receipts_receipt_number_unique');
            $table->unique(['company_id', 'receipt_number'], 'uq_company_rcp_no');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('invoices_invoice_number_unique');
            $table->unique(['company_id', 'invoice_number'], 'uq_company_inv_no');
        });

        Schema::table('dispatches', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('dispatches_dispatch_number_unique');
            $table->unique(['company_id', 'dispatch_number'], 'uq_company_dsp_no');
        });

        Schema::table('deliveries', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('deliveries_delivery_number_unique');
            $table->unique(['company_id', 'delivery_number'], 'uq_company_dlv_no');
        });

        Schema::table('transporter_expenses', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
        });

        Schema::table('transporter_payments', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('transporter_payments_voucher_number_unique');
            $table->unique(['company_id', 'voucher_number'], 'uq_company_tpv_no');
        });

        Schema::table('expense_categories', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('expense_categories_name_unique');
            $table->unique(['company_id', 'name'], 'uq_company_exp_cat');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('expenses_expense_number_unique');
            $table->unique(['company_id', 'expense_number'], 'uq_company_exp_no');
        });

        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->index(['company_id', 'account_type', 'account_id'], 'idx_ledger_company_acct');
        });
    }

    public function down(): void
    {
        $tables = [
            'ledger_entries', 'expenses', 'expense_categories', 'transporter_payments',
            'transporter_expenses', 'deliveries', 'dispatches', 'invoices', 'receipts',
            'booking_payments', 'bookings', 'transporter_rates', 'vendor_rates',
            'documents', 'vehicles', 'transporters', 'products', 'units',
            'product_categories', 'vendors', 'locations', 'audit_logs', 'settings', 'users',
        ];
        foreach ($tables as $t) {
            if (Schema::hasColumn($t, 'company_id')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('company_id');
                });
            }
        }
    }
};
