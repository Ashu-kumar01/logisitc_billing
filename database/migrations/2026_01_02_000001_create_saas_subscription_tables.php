<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->unsignedInteger('duration_months');
            $table->decimal('original_price', 12, 2);
            $table->decimal('discounted_price', 12, 2);
            $table->string('badge_text', 50)->nullable();
            $table->text('description')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('subscription_offers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('coupon_code', 50)->nullable()->unique();
            $table->enum('discount_type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('discount_value', 12, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->json('applicable_plan_ids')->nullable();
            $table->boolean('is_limited_time')->default(false);
            $table->string('banner_text', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('company_code', 30)->unique();
            $table->string('name', 160);
            $table->string('slug', 160)->unique();
            $table->string('logo_path')->nullable();
            $table->string('email', 150)->unique();
            $table->string('mobile', 25);
            $table->text('address')->nullable();
            $table->string('gst_number', 30)->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active')->index();
            $table->foreignId('current_plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->enum('subscription_status', ['trial', 'active', 'expired', 'cancelled'])->default('trial')->index();
            $table->date('subscription_starts_at')->nullable();
            $table->date('subscription_ends_at')->nullable()->index();
            $table->timestamp('last_backup_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('company_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->foreignId('offer_id')->nullable()->constrained('subscription_offers')->nullOnDelete();
            $table->date('starts_at');
            $table->date('ends_at');
            $table->decimal('amount_paid', 12, 2)->default(0.00);
            $table->enum('status', ['active', 'expired', 'cancelled', 'pending'])->default('active')->index();
            $table->boolean('auto_renew')->default(false);
            $table->timestamps();

            $table->index(['company_id', 'status'], 'idx_cs_company_status');
        });

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('company_subscription_id')->nullable()->constrained('company_subscriptions')->nullOnDelete();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->foreignId('offer_id')->nullable()->constrained('subscription_offers')->nullOnDelete();
            $table->string('invoice_number', 40)->unique();
            $table->string('gateway', 40)->default('razorpay');
            $table->string('gateway_order_id', 100)->nullable()->index();
            $table->string('gateway_payment_id', 100)->nullable()->index();
            $table->string('gateway_signature', 255)->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2);
            $table->string('currency', 10)->default('INR');
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending')->index();
            $table->timestamp('paid_at')->nullable();
            $table->json('payload')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('saas_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('type', 60)->default('info')->index();
            $table->string('title', 160);
            $table->text('message');
            $table->string('action_url')->nullable();
            $table->boolean('is_read')->default(false)->index();
            $table->string('dedupe_key', 120)->nullable()->index();
            $table->timestamps();
        });

        Schema::create('company_backups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('user_permission', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->unique(['user_id', 'permission_id'], 'uq_user_permission');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permission');
        Schema::dropIfExists('company_backups');
        Schema::dropIfExists('saas_notifications');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('company_subscriptions');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('subscription_offers');
        Schema::dropIfExists('subscription_plans');
    }
};
