<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('category', 20)->default('PRINT'); // PRINT | FINISHING
            $table->string('paper_size', 20)->nullable(); // A4 | F4 | A3 | PHOTO | ANY
            $table->string('color_mode', 20)->nullable(); // BW | COLOR | ANY
            $table->string('unit_label', 30)->default('lembar');
            $table->unsignedInteger('price');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_tariffs');
    }
};
