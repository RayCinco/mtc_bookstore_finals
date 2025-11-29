<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Orders Table
        Schema::create('orders', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Reference to user (nullable for guest orders)
            $table->unsignedBigInteger('user_id')->nullable();

            // Unique order number
            $table->string('order_number', 50)->unique();

            // Customer info snapshot
            $table->string('full_name', 255);
            $table->string('student_id', 50)->nullable();
            $table->string('email', 255);
            $table->string('phone', 20);

            // Pickup info
            $table->date('pickup_date');
            $table->string('pickup_time', 50);

            // Optional instructions
            $table->text('special_instructions')->nullable();

            // Total amount
            $table->decimal('total_amount', 10, 2);

            // Order status
            $table->enum('status', ['pending', 'confirmed', 'ready', 'completed', 'cancelled'])
                  ->default('pending');

            // Timestamps
            $table->timestamps();

            // Soft deletes
            $table->softDeletes();

            // Indexes for queries
            $table->index('user_id', 'idx_user_id');
            $table->index('status', 'idx_status');
            $table->index('pickup_date', 'idx_pickup_date');
            $table->index('order_number', 'idx_order_number');

            // Foreign key (optional)
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        // Order Items Table
        Schema::create('order_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id')->nullable(); // allow NULL if product deleted
            $table->string('name', 255);
            $table->string('image', 500)->nullable();
            $table->string('category', 100)->nullable();
            $table->integer('quantity');
            $table->string('selected_size', 10)->nullable();
            $table->decimal('subtotal', 10, 2);
            $table->boolean('is_reservation')->default(false);
            $table->timestamps();

            // Indexes
            $table->index('order_id', 'idx_order_id');
            $table->index('product_id', 'idx_product_id');

            // Foreign keys
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('restrict');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('set null');
        });

        // Order History Table
        Schema::create('order_history', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');

            // optional: you can keep action for labeling
            $table->string('action', 100)->nullable();

            // new JSON audit fields
            $table->json('old_data')->nullable();
            $table->json('new_data')->nullable();

            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            // indexes
            $table->index('order_id', 'idx_order_history_order_id');
            $table->index('action', 'idx_order_history_action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_history');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
