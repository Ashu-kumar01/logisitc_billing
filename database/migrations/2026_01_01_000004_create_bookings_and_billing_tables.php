<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number', 30)->unique();
            $table->date('booking_date')->index();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->string('vendor_mobile', 25);
            $table->foreignId('pickup_city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('pickup_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->text('pickup_address');
            $table->foreignId('booking_staff_id')->constrained('users')->restrictOnDelete();
            $table->date('expected_dispatch_date')->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->enum('status', [
                'booked',
                'received',
                'ready_for_dispatch',
                'partially_dispatched',
                'dispatched',
                'in_transit',
                'partially_delivered',
                'delivered',
                'failed_delivery',
                'returned',
                'cancelled',
            ])->default('booked')->index();
            $table->decimal('total_quantity', 12, 3)->default(0.000);
            $table->decimal('subtotal_vendor_charges', 14, 2)->default(0.00);
            $table->decimal('extra_charges', 14, 2)->default(0.00);
            $table->decimal('tax_amount', 14, 2)->default(0.00);
            $table->decimal('total_vendor_amount', 14, 2)->default(0.00);
            $table->decimal('estimated_transporter_cost', 14, 2)->default(0.00);
            $table->decimal('actual_transporter_cost', 14, 2)->default(0.00);
            $table->decimal('allocated_expenses', 14, 2)->default(0.00);
            $table->decimal('paid_amount', 14, 2)->default(0.00);
            $table->decimal('refunded_amount', 14, 2)->default(0.00);
            $table->decimal('balance_amount', 14, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('share_token', 64)->unique()->nullable();
            $table->string('idempotency_key', 64)->unique()->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['vendor_id', 'booking_date'], 'idx_bk_vendor_date');
        });

        Schema::create('booking_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('destination_city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('destination_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->text('destination_address');
            $table->string('receiver_name', 120);
            $table->string('receiver_mobile', 25);
            $table->date('expected_delivery_date')->nullable();
            $table->decimal('vendor_charge_subtotal', 14, 2)->default(0.00);
            $table->decimal('transporter_cost_subtotal', 14, 2)->default(0.00);
            $table->enum('status', [
                'booked',
                'received',
                'ready_for_dispatch',
                'partially_dispatched',
                'dispatched',
                'in_transit',
                'partially_delivered',
                'delivered',
                'failed_delivery',
                'returned',
                'cancelled',
            ])->default('booked')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'destination_city_id'], 'idx_bkd_booking_city');
        });

        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('booking_destination_id')->constrained('booking_destinations')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->string('description')->nullable();
            $table->decimal('quantity', 12, 3);
            $table->decimal('dispatched_quantity', 12, 3)->default(0.000);
            $table->decimal('delivered_quantity', 12, 3)->default(0.000);

            // Rate master references (nullable if manual override) + immutable historical snapshots
            $table->foreignId('vendor_rate_id')->nullable()->constrained('vendor_rates')->nullOnDelete();
            $table->foreignId('transporter_rate_id')->nullable()->constrained('transporter_rates')->nullOnDelete();
            $table->enum('vendor_rate_type', ['per_piece', 'per_kg', 'per_ton', 'per_bag', 'per_box', 'per_trip', 'fixed'])->default('per_piece');
            $table->decimal('vendor_rate_amount', 12, 2)->default(0.00);
            $table->decimal('vendor_minimum_charge', 12, 2)->default(0.00);
            $table->decimal('vendor_charge', 14, 2)->default(0.00);

            $table->enum('transporter_rate_type', ['per_piece', 'per_kg', 'per_ton', 'per_bag', 'per_box', 'per_trip', 'fixed'])->default('per_piece');
            $table->decimal('transporter_rate_amount', 12, 2)->default(0.00);
            $table->decimal('transporter_minimum_charge', 12, 2)->default(0.00);
            $table->decimal('transporter_cost', 14, 2)->default(0.00);

            $table->boolean('is_vendor_rate_overridden')->default(false);
            $table->boolean('is_transporter_rate_overridden')->default(false);
            $table->text('override_reason')->nullable();
            $table->foreignId('overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('item_profit', 14, 2)->default(0.00);
            $table->timestamps();

            $table->index(['booking_id', 'product_id'], 'idx_bki_booking_product');
        });

        Schema::create('booking_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('booking_destination_id')->nullable()->constrained('booking_destinations')->cascadeOnDelete();
            $table->string('charge_type', 50);
            $table->string('description')->nullable();
            $table->decimal('amount', 12, 2);
            $table->boolean('is_taxable')->default(false);
            $table->timestamps();
        });

        Schema::create('booking_payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 30)->unique();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->restrictOnDelete();
            $table->enum('transaction_type', ['collection', 'advance', 'refund', 'adjustment'])->default('collection')->index();
            $table->decimal('amount', 14, 2);
            $table->date('payment_date')->index();
            $table->enum('payment_mode', ['cash', 'upi', 'bank_transfer', 'cheque', 'other'])->default('cash');
            $table->string('transaction_reference', 100)->nullable();
            $table->string('idempotency_key', 64)->unique()->nullable();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->enum('status', ['completed', 'reversed'])->default('completed');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['vendor_id', 'payment_date'], 'idx_bp_vendor_date');
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 30)->unique();
            $table->enum('receipt_type', ['booking_receipt', 'payment_receipt', 'consignment_note', 'tax_invoice'])->default('booking_receipt');
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('booking_payment_id')->nullable()->constrained('booking_payments')->nullOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('issued_at');
            $table->unsignedInteger('reprint_count')->default(0);
            $table->timestamp('last_printed_at')->nullable();
            $table->string('share_token', 64)->unique();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 30)->unique();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->date('invoice_date')->index();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('cgst_rate', 5, 2)->default(0.00);
            $table->decimal('cgst_amount', 14, 2)->default(0.00);
            $table->decimal('sgst_rate', 5, 2)->default(0.00);
            $table->decimal('sgst_amount', 14, 2)->default(0.00);
            $table->decimal('igst_rate', 5, 2)->default(0.00);
            $table->decimal('igst_amount', 14, 2)->default(0.00);
            $table->decimal('total_amount', 14, 2);
            $table->string('gstin_company', 30)->nullable();
            $table->string('gstin_vendor', 30)->nullable();
            $table->enum('status', ['issued', 'cancelled'])->default('issued');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('booking_payments');
        Schema::dropIfExists('booking_charges');
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('booking_destinations');
        Schema::dropIfExists('bookings');
    }
};
