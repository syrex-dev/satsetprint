<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 40)->unique();
            $table->string('customer_name')->default('Pelanggan');
            $table->string('customer_phone', 30)->index();
            $table->string('paper_size', 20)->default('A4');
            $table->string('color_mode', 20)->default('BW'); // BW | COLOR
            $table->unsignedInteger('copies')->default(1);
            $table->string('binding_type', 30)->default('NONE'); // NONE | LAKBAN | SPIRAL | LAMINATING
            $table->string('pickup_method', 20)->default('PICKUP'); // PICKUP | DELIVERY
            $table->text('delivery_address')->nullable();
            $table->unsignedInteger('total_pages')->default(0);
            $table->unsignedInteger('estimated_price')->default(0);
            $table->unsignedInteger('final_price')->nullable();
            $table->string('payment_status', 30)->default('UNPAID'); // UNPAID | WAITING_VERIFICATION | PAID
            $table->string('payment_proof_path')->nullable();
            $table->string('status', 30)->default('DRAFT')->index(); // DRAFT | PENDING_CONFIRMATION | QUEUED | PRINTING | READY | COMPLETED | CANCELLED
            $table->text('notes')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_orders');
    }
};
