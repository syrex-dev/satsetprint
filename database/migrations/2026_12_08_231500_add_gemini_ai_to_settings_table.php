<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->boolean('ai_enabled')->default(false)->after('telegram_notify_active');
            $table->text('gemini_api_key')->nullable()->after('ai_enabled');
            $table->string('gemini_model', 64)->default('gemini-2.5-flash')->after('gemini_api_key');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn(['ai_enabled', 'gemini_api_key', 'gemini_model']);
        });
    }
};
