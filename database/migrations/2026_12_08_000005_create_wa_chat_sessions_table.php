<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wa_chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 30)->unique();
            $table->string('customer_name')->nullable();
            $table->string('state', 40)->default('IDLE'); // IDLE | AWAITING_OPTIONS | AWAITING_PAYMENT_PROOF | HUMAN_HANDOFF
            $table->foreignId('active_order_id')->nullable()->constrained('print_orders')->nullOnDelete();
            $table->timestamp('handoff_until')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->json('context')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_chat_sessions');
    }
};
