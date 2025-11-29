<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 255);
            $table->decimal('price', 10, 2);
            $table->decimal('original_price', 10, 2)->nullable();
            $table->string('category', 255)->nullable();
            $table->decimal('rating', 2, 1)->default(0);
            $table->string('image', 500)->nullable();
            $table->text('description')->nullable();
            $table->json('sizes')->nullable()->comment('JSON object: {"S":10,"M":5,"L":3}');
            $table->integer('quantity')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index('category', 'idx_category');
            $table->index('name', 'idx_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};