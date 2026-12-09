<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('origin_city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('destination_city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->enum('rate_type', ['per_piece', 'per_kg', 'per_ton', 'per_bag', 'per_box', 'per_trip', 'fixed'])->default('per_piece');
            $table->decimal('rate_amount', 12, 2);
            $table->decimal('minimum_charge', 12, 2)->default(0.00);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['origin_city_id', 'destination_city_id', 'status'], 'idx_vr_route_status');
            $table->index(['vendor_id', 'origin_city_id', 'destination_city_id'], 'idx_vr_vendor_route');
        });

        Schema::create('transporter_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transporter_id')->nullable()->constrained('transporters')->nullOnDelete();
            $table->foreignId('origin_city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('destination_city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->enum('rate_type', ['per_piece', 'per_kg', 'per_ton', 'per_bag', 'per_box', 'per_trip', 'fixed'])->default('per_piece');
            $table->decimal('rate_amount', 12, 2);
            $table->decimal('minimum_charge', 12, 2)->default(0.00);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['origin_city_id', 'destination_city_id', 'status'], 'idx_tr_route_status');
            $table->index(['transporter_id', 'origin_city_id', 'destination_city_id'], 'idx_tr_transporter_route');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transporter_rates');
        Schema::dropIfExists('vendor_rates');
    }
};
