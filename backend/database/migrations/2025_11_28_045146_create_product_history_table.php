<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_history', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Product ID (no foreign key so history survives product deletion)
            $table->unsignedBigInteger('product_id');

            // Action type: create_product, update_product, restock_product, delete_product
            $table->string('action', 100);

            // Old and new values (TEXT/JSON)
            $table->longText('old_value')->nullable();
            $table->longText('new_value')->nullable();

            // Timestamp
            $table->timestamp('created_at')->useCurrent();

            // Indexes for fast queries
            $table->index('product_id', 'idx_product_history_product_id');
            $table->index('action', 'idx_product_history_action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_history');
    }
};