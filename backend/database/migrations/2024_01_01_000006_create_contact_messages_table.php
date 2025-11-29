<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->bigIncrements('id');

            // CUSTOMER INFO
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name', 255);
            $table->string('email', 255);

            // INQUIRY CONTENT
            $table->string('subject', 500);
            $table->text('message');

            // ADMIN REPLY (one-time only)
            $table->text('reply_message')->nullable();
            $table->timestamp('replied_at')->nullable();

            // STATUS
            $table->enum('status', ['unread', 'read'])->default('unread');

            // TIMESTAMPS
            $table->timestamps(); // creates created_at and updated_at

            // INDEXES
            $table->index('status', 'idx_status');
            $table->index('email', 'idx_email');

            // Optional foreign key if you want to link user_id to users table
            // $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
