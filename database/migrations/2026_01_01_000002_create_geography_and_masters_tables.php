<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('code', 15)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('state_id')->constrained('states')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('code', 15)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['state_id', 'name'], 'uq_state_city');
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->string('location_name', 150);
            $table->string('pin_code', 15)->nullable();
            $table->text('full_address');
            $table->string('contact_person', 120)->nullable();
            $table->string('contact_number', 25)->nullable();
            $table->enum('location_type', ['pickup', 'delivery', 'warehouse', 'both'])->default('both')->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('vendor_code', 30)->unique();
            $table->string('vendor_name', 150)->index();
            $table->string('contact_person', 120)->nullable();
            $table->string('mobile', 25)->index();
            $table->string('alternate_mobile', 25)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('gst_number', 30)->nullable();
            $table->string('pan_number', 20)->nullable();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('pin_code', 15)->nullable();
            $table->text('full_address')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0.00);
            $table->enum('opening_balance_type', ['debit', 'credit'])->default('debit');
            $table->string('payment_terms', 80)->default('Immediate');
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('short_code', 20)->unique();
            $table->boolean('allows_decimal')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('product_code', 40)->unique();
            $table->string('product_name', 150)->index();
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->string('hsn_code', 30)->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('transporters', function (Blueprint $table) {
            $table->id();
            $table->string('transporter_code', 30)->unique();
            $table->string('transporter_name', 150)->index();
            $table->string('company_name', 150)->nullable();
            $table->string('mobile', 25)->index();
            $table->string('alternate_mobile', 25)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('gst_number', 30)->nullable();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->text('address')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0.00);
            $table->enum('opening_balance_type', ['credit', 'debit'])->default('credit');
            $table->string('payment_terms', 80)->default('On Delivery');
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transporter_id')->constrained('transporters')->restrictOnDelete();
            $table->string('vehicle_number', 40)->unique();
            $table->string('vehicle_type', 80);
            $table->string('vehicle_capacity', 60)->nullable();
            $table->string('driver_name', 120)->nullable();
            $table->string('driver_mobile', 25)->nullable();
            $table->text('registration_details')->nullable();
            $table->enum('status', ['active', 'inactive', 'maintenance'])->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('documentable_type', 120);
            $table->unsignedBigInteger('documentable_id');
            $table->string('title', 150);
            $table->string('document_type', 60)->default('other');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id'], 'idx_doc_subject');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('transporters');
        Schema::dropIfExists('products');
        Schema::dropIfExists('units');
        Schema::dropIfExists('product_categories');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('states');
    }
};
