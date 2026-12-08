<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_logs', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 30)->index();
            $table->string('sender_name')->nullable();
            $table->string('direction', 10)->default('IN'); // IN | OUT | ADMIN
            $table->text('message');
            $table->string('media_type', 30)->nullable();
            $table->foreignId('print_order_id')->nullable()->constrained('print_orders')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_logs');
    }
};
