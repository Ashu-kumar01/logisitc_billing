<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispatches', function (Blueprint $table) {
            $table->id();
            $table->string('dispatch_number', 30)->unique();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('booking_destination_id')->constrained('booking_destinations')->restrictOnDelete();
            $table->foreignId('transporter_id')->constrained('transporters')->restrictOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('driver_name', 120)->nullable();
            $table->string('driver_mobile', 25)->nullable();
            $table->date('dispatch_date')->index();
            $table->string('lr_number', 60)->nullable();
            $table->string('eway_bill_number', 60)->nullable();
            $table->decimal('actual_transport_cost', 14, 2)->default(0.00);
            $table->enum('status', [
                'pending',
                'dispatched',
                'in_transit',
                'partially_delivered',
                'delivered',
                'failed_delivery',
                'returned',
                'cancelled',
            ])->default('dispatched')->index();
            $table->foreignId('dispatched_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['booking_id', 'dispatch_date'], 'idx_dsp_booking_date');
        });

        Schema::create('dispatch_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispatch_id')->constrained('dispatches')->cascadeOnDelete();
            $table->foreignId('booking_item_id')->constrained('booking_items')->restrictOnDelete();
            $table->decimal('dispatched_quantity', 12, 3);
            $table->decimal('delivered_quantity', 12, 3)->default(0.000);
            $table->decimal('unit_transport_cost', 12, 2)->default(0.00);
            $table->decimal('line_transport_cost', 14, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_number', 30)->unique();
            $table->foreignId('dispatch_id')->constrained('dispatches')->restrictOnDelete();
            $table->date('delivery_date')->index();
            $table->string('receiver_name', 120);
            $table->string('receiver_mobile', 25)->nullable();
            $table->enum('delivery_status', [
                'in_transit',
                'partially_delivered',
                'delivered',
                'failed_delivery',
                'returned',
            ])->default('delivered')->index();
            $table->string('pod_path')->nullable();
            $table->string('signature_path')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('delivery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->foreignId('dispatch_item_id')->constrained('dispatch_items')->restrictOnDelete();
            $table->decimal('delivered_quantity', 12, 3);
            $table->decimal('damaged_quantity', 12, 3)->default(0.000);
            $table->decimal('returned_quantity', 12, 3)->default(0.000);
            $table->string('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('transporter_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transporter_id')->constrained('transporters')->restrictOnDelete();
            $table->foreignId('dispatch_id')->constrained('dispatches')->restrictOnDelete();
            $table->decimal('transport_amount', 14, 2)->default(0.00);
            $table->decimal('loading_charges', 14, 2)->default(0.00);
            $table->decimal('unloading_charges', 14, 2)->default(0.00);
            $table->decimal('additional_charges', 14, 2)->default(0.00);
            $table->decimal('total_amount', 14, 2)->default(0.00);
            $table->decimal('paid_amount', 14, 2)->default(0.00);
            $table->decimal('balance_amount', 14, 2)->default(0.00);
            $table->date('expense_date')->index();
            $table->enum('status', ['unpaid', 'partial', 'paid', 'cancelled'])->default('unpaid')->index();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('dispatch_id', 'uq_te_dispatch');
        });

        Schema::create('transporter_payments', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_number', 30)->unique();
            $table->foreignId('transporter_id')->constrained('transporters')->restrictOnDelete();
            $table->foreignId('transporter_expense_id')->nullable()->constrained('transporter_expenses')->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('payment_date')->index();
            $table->enum('payment_mode', ['cash', 'upi', 'bank_transfer', 'cheque', 'other'])->default('bank_transfer');
            $table->string('transaction_reference', 100)->nullable();
            $table->string('idempotency_key', 64)->unique()->nullable();
            $table->foreignId('paid_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['transporter_id', 'payment_date'], 'idx_tp_transporter_date');
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_number', 30)->unique();
            $table->foreignId('expense_category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->date('expense_date')->index();
            $table->decimal('amount', 14, 2);
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('dispatch_id')->nullable()->constrained('dispatches')->nullOnDelete();
            $table->enum('payment_mode', ['cash', 'upi', 'bank_transfer', 'cheque', 'other'])->default('cash');
            $table->string('reference_number', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('attachment_path')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->enum('account_type', ['vendor', 'transporter']);
            $table->unsignedBigInteger('account_id');
            $table->date('entry_date');
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('voucher_number', 40)->nullable();
            $table->string('particulars');
            $table->decimal('debit', 14, 2)->default(0.00);
            $table->decimal('credit', 14, 2)->default(0.00);
            $table->decimal('balance_after', 14, 2)->default(0.00);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['account_type', 'account_id', 'entry_date'], 'idx_ledger_acct_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('transporter_payments');
        Schema::dropIfExists('transporter_expenses');
        Schema::dropIfExists('delivery_items');
        Schema::dropIfExists('deliveries');
        Schema::dropIfExists('dispatch_items');
        Schema::dropIfExists('dispatches');
    }
};
