<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ─────────────────────────────────────────────────────────────
        // 1. ORDERS (main order header)
        // ─────────────────────────────────────────────────────────────
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Identifiers
            $table->string('order_number')->unique();       // human-friendly, e.g. ORD-2026-000123
            $table->string('invoice_number')->nullable()->unique();

            // Relationships
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('shop_id')->nullable()->constrained('shops')->onDelete('set null');
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();

            // Customer snapshot (so order stays intact if user is deleted)
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone_code')->nullable();
            $table->string('customer_phone')->nullable();

            // Status
            $table->enum('status', [
                'pending',
                'confirmed',
                'processing',
                'packed',
                'shipped',
                'out_for_delivery',
                'delivered',
                'cancelled',
                'returned',
                'refunded',
                'failed',
            ])->default('pending');

            $table->enum('payment_status', [
                'unpaid',
                'pending',
                'paid',
                'partially_paid',
                'refunded',
                'partially_refunded',
                'failed',
            ])->default('unpaid');

            $table->enum('fulfillment_status', [
                'unfulfilled',
                'partially_fulfilled',
                'fulfilled',
                'returned',
            ])->default('unfulfilled');

            // Money (store in minor units OR decimal — pick one and stick to it)
            $table->string('currency', 3)->default('USD');
            $table->decimal('subtotal', 12, 2)->default(0);        // items only
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('shipping_total', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);     // final amount
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('refunded_amount', 12, 2)->default(0);

            // Discount reference
            $table->foreignId('discount_id')->nullable()->constrained('discounts')->onDelete('set null');
            $table->string('coupon_code')->nullable();

            // Notes
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->text('cancellation_reason')->nullable();

            // Flags
            $table->boolean('is_gift')->default(false);
            $table->text('gift_message')->nullable();
            $table->boolean('is_wholesale')->default(false);

            // Source
            $table->string('source')->default('web'); // web, mobile_app, pos, admin, api

            // Timestamps
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('order_number');
            $table->index('status');
            $table->index('payment_status');
            $table->index('fulfillment_status');
            $table->index(['user_id', 'status']);
            $table->index(['shop_id', 'status']);
            $table->index('created_at');
        });

        // ─────────────────────────────────────────────────────────────
        // 2. ORDER ITEMS (line items)
        // ─────────────────────────────────────────────────────────────
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained('products')->onDelete('set null');
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();

            // Product snapshot (survives product deletion)
            $table->string('product_name');
            $table->string('product_sku')->nullable();
            $table->string('product_image')->nullable();

            // Variant references
            $table->foreignId('color_id')->nullable()->constrained('colors')->onDelete('set null');
            $table->foreignId('size_id')->nullable()->constrained('sizes')->onDelete('set null');
            $table->string('variant_label')->nullable(); // e.g. "Red / XL"

            // Quantity & Pricing
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('unit_cost', 12, 2)->nullable();       // cost at time of order
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2)->default(0);       // (unit_price * qty) - discount + tax

            // Fulfillment
            $table->integer('quantity_shipped')->default(0);
            $table->integer('quantity_refunded')->default(0);
            $table->enum('item_status', [
                'pending', 'processing', 'shipped', 'delivered',
                'cancelled', 'returned', 'refunded',
            ])->default('pending');

            // Extras
            $table->json('options')->nullable(); // any custom attributes
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index('order_id');
            $table->index('product_id');
            $table->index('item_status');
        });

        // ─────────────────────────────────────────────────────────────
        // 3. ORDER ADDRESSES (billing + shipping, 1 order = 2 rows max)
        // ─────────────────────────────────────────────────────────────
        Schema::create('order_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');

            $table->enum('type', ['billing', 'shipping']);

            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('company')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_code')->nullable();
            $table->string('phone')->nullable();

            $table->text('address_line_1');
            $table->text('address_line_2')->nullable();
            $table->string('city');
            $table->string('state')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('country');
            $table->string('country_code', 3)->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->timestamps();

            $table->index('order_id');
            $table->index('type');
        });

        // ─────────────────────────────────────────────────────────────
        // 4. ORDER STATUS HISTORY (audit trail)
        // ─────────────────────────────────────────────────────────────
        Schema::create('order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');

            $table->string('field');          // e.g. 'status', 'payment_status'
            $table->string('from')->nullable();
            $table->string('to');

            $table->foreignId('changed_by')->nullable()->constrained('admins')->onDelete('set null');
            $table->string('changed_by_type')->nullable(); // admin, vendor, system, customer
            $table->text('note')->nullable();
            $table->boolean('notify_customer')->default(false);

            $table->timestamps();

            $table->index(['order_id', 'field']);
            $table->index('created_at');
        });

        // ─────────────────────────────────────────────────────────────
        // 5. ORDER PAYMENTS (an order can have multiple payment attempts)
        // ─────────────────────────────────────────────────────────────
        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');

            $table->string('payment_method');     // cod, card, stripe, paypal, bkash, razorpay...
            $table->string('transaction_id')->nullable()->unique();
            $table->string('gateway_reference')->nullable();
            $table->string('gateway_name')->nullable();

            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('USD');

            $table->enum('status', [
                'pending', 'processing', 'completed',
                'failed', 'cancelled', 'refunded', 'partially_refunded',
            ])->default('pending');

            $table->json('gateway_response')->nullable();
            $table->text('failure_reason')->nullable();

            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('transaction_id');
            $table->index('status');
        });

        // ─────────────────────────────────────────────────────────────
        // 6. ORDER SHIPMENTS (tracking)
        // ─────────────────────────────────────────────────────────────
        Schema::create('order_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');

            $table->string('carrier')->nullable();           // e.g. DHL, FedEx
            $table->string('tracking_number')->nullable();
            $table->string('tracking_url')->nullable();
            $table->string('service_level')->nullable();     // standard, express
            $table->string('shipment_id')->nullable();       // carrier's internal ID

            $table->enum('status', [
                'pending', 'label_created', 'picked_up',
                'in_transit', 'out_for_delivery',
                'delivered', 'failed', 'returned',
            ])->default('pending');

            $table->decimal('weight', 10, 2)->nullable();
            $table->decimal('shipping_cost', 12, 2)->default(0);

            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('estimated_delivery_at')->nullable();
            $table->timestamp('delivered_at')->nullable();

            $table->json('meta')->nullable(); // raw carrier payload
            $table->timestamps();

            $table->index('order_id');
            $table->index('tracking_number');
            $table->index('status');
        });
    }

    public function down(): void
    {
        // Drop in reverse dependency order
        Schema::dropIfExists('order_shipments');
        Schema::dropIfExists('order_payments');
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('order_addresses');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};