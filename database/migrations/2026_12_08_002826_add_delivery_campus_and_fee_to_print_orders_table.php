<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_orders', function (Blueprint $table) {
            $table->string('delivery_campus', 30)->nullable()->after('pickup_method')->index();
            $table->unsignedInteger('delivery_fee')->default(0)->after('delivery_campus');
        });
    }

    public function down(): void
    {
        Schema::table('print_orders', function (Blueprint $table) {
            $table->dropIndex(['delivery_campus']);
            $table->dropColumn(['delivery_campus', 'delivery_fee']);
        });
    }
};
