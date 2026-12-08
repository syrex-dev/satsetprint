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
            $table->string('open_time', 5)->nullable()->default('07:00')->after('business_hours');
            $table->string('close_time', 5)->nullable()->default('21:00')->after('open_time');
            $table->json('open_days')->nullable()->after('close_time');
            $table->boolean('is_force_closed')->default(false)->after('open_days');
            $table->string('closed_notice', 300)->nullable()->after('is_force_closed');
        });

        DB::table('settings')->update([
            'open_days' => json_encode([1, 2, 3, 4, 5, 6, 7]),
        ]);
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn([
                'open_time',
                'close_time',
                'open_days',
                'is_force_closed',
                'closed_notice',
            ]);
        });
    }
};
