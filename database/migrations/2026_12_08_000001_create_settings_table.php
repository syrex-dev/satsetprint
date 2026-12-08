<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('store_name')->default('Sat Set Print');
            $table->string('store_tagline')->nullable()->default('Cetak Dokumen Cepat & Rapi via WhatsApp');
            $table->string('business_hours')->nullable()->default('07.00 - 21.00 WIB');
            $table->string('store_address')->nullable();
            $table->string('admin_whatsapp', 30)->nullable();
            $table->boolean('whatsapp_bot_active')->default(false);
            $table->string('whatsapp_bot_phone', 30)->nullable();
            $table->boolean('whatsapp_auto_reply')->default(true);
            $table->boolean('whatsapp_status_notify')->default(true);
            $table->string('qris_image_path')->nullable();
            $table->text('bank_account_info')->nullable();
            $table->text('telegram_bot_token')->nullable();
            $table->string('telegram_chat_id')->nullable();
            $table->boolean('telegram_notify_active')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
