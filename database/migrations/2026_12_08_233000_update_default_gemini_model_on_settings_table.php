<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->string('gemini_model', 64)->default('gemini-3.5-flash-lite')->change();
        });

        DB::table('settings')
            ->where('gemini_model', 'like', 'gemini-2.%')
            ->update(['gemini_model' => 'gemini-3.5-flash-lite']);
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->string('gemini_model', 64)->default('gemini-2.5-flash')->change();
        });
    }
};
