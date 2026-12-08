<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_tariffs', function (Blueprint $table): void {
            $table->unsignedInteger('cost_price')->default(0)->after('price');
        });

        Schema::table('print_orders', function (Blueprint $table): void {
            $table->unsignedInteger('cost_total')->default(0)->after('estimated_price');
            $table->unsignedInteger('final_cost')->nullable()->after('cost_total');
        });

        $defaultCosts = [
            'BW_A4' => 150,
            'COLOR_A4' => 500,
            'BW_F4' => 200,
            'COLOR_F4' => 600,
            'BW_A3' => 700,
            'COLOR_A3' => 1800,
            'BIND_LAKBAN' => 1000,
            'BIND_SPIRAL' => 4000,
            'LAMINATING' => 1200,
        ];

        foreach ($defaultCosts as $code => $cost) {
            DB::table('print_tariffs')->where('code', $code)->update(['cost_price' => $cost]);
        }
    }

    public function down(): void
    {
        Schema::table('print_tariffs', function (Blueprint $table): void {
            $table->dropColumn('cost_price');
        });

        Schema::table('print_orders', function (Blueprint $table): void {
            $table->dropColumn(['cost_total', 'final_cost']);
        });
    }
};
