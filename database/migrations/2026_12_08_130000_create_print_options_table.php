<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_options', function (Blueprint $table): void {
            $table->id();
            $table->string('group', 24)->index();
            $table->string('code', 40);
            $table->string('label', 100);
            $table->string('keywords', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['group', 'code']);
        });

        $now = now();
        $defaults = [
            // Kertas
            ['group' => 'PAPER', 'code' => 'A4', 'label' => 'A4', 'keywords' => 'a4', 'sort_order' => 1],
            ['group' => 'PAPER', 'code' => 'F4', 'label' => 'F4 / Folio', 'keywords' => 'f4,folio', 'sort_order' => 2],
            ['group' => 'PAPER', 'code' => 'A3', 'label' => 'A3', 'keywords' => 'a3', 'sort_order' => 3],

            // Warna
            ['group' => 'COLOR', 'code' => 'BW', 'label' => 'Hitam Putih', 'keywords' => 'bw,hitam putih,hitam', 'sort_order' => 1],
            ['group' => 'COLOR', 'code' => 'COLOR', 'label' => 'Warna', 'keywords' => 'warna,color,full color', 'sort_order' => 2],

            // Finishing / Jilid
            ['group' => 'BINDING', 'code' => 'NONE', 'label' => 'Tanpa Jilid', 'keywords' => 'tanpa jilid,polos', 'sort_order' => 1],
            ['group' => 'BINDING', 'code' => 'LAKBAN', 'label' => 'Jilid Lakban / Mika', 'keywords' => 'jilid,lakban,mika', 'sort_order' => 2],
            ['group' => 'BINDING', 'code' => 'SPIRAL', 'label' => 'Jilid Spiral', 'keywords' => 'spiral', 'sort_order' => 3],
            ['group' => 'BINDING', 'code' => 'LAMINATING', 'label' => 'Laminating (per halaman)', 'keywords' => 'laminating,laminat', 'sort_order' => 4],

            // Pengambilan / Antar Kampus
            ['group' => 'DELIVERY', 'code' => 'POLTEKMI', 'label' => 'Antar ke Politeknik Mardira Indonesia (Majalengka)', 'keywords' => 'poltekmi,mardira,pmi', 'sort_order' => 1],
            ['group' => 'DELIVERY', 'code' => 'POLMAN', 'label' => 'Antar ke Politeknik Manufaktur Bandung (Majalengka)', 'keywords' => 'polman,manufaktur', 'sort_order' => 2],
        ];

        foreach ($defaults as $row) {
            DB::table('print_options')->insert(array_merge($row, [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('print_options');
    }
};
