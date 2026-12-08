<?php

namespace Database\Seeders;

use App\Models\PrintOption;
use Illuminate\Database\Seeder;

class PrintOptionSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['group' => PrintOption::GROUP_PAPER, 'code' => 'A4', 'label' => 'A4', 'keywords' => 'a4', 'sort_order' => 1],
            ['group' => PrintOption::GROUP_PAPER, 'code' => 'F4', 'label' => 'F4 / Folio', 'keywords' => 'f4,folio', 'sort_order' => 2],
            ['group' => PrintOption::GROUP_PAPER, 'code' => 'A3', 'label' => 'A3', 'keywords' => 'a3', 'sort_order' => 3],

            ['group' => PrintOption::GROUP_COLOR, 'code' => 'BW', 'label' => 'Hitam Putih', 'keywords' => 'bw,hitam putih,hitam', 'sort_order' => 1],
            ['group' => PrintOption::GROUP_COLOR, 'code' => 'COLOR', 'label' => 'Warna', 'keywords' => 'warna,color,full color', 'sort_order' => 2],

            ['group' => PrintOption::GROUP_BINDING, 'code' => 'NONE', 'label' => 'Tanpa Jilid', 'keywords' => 'tanpa jilid,polos', 'sort_order' => 1],
            ['group' => PrintOption::GROUP_BINDING, 'code' => 'LAKBAN', 'label' => 'Jilid Lakban / Mika', 'keywords' => 'jilid,lakban,mika', 'sort_order' => 2],
            ['group' => PrintOption::GROUP_BINDING, 'code' => 'SPIRAL', 'label' => 'Jilid Spiral', 'keywords' => 'spiral', 'sort_order' => 3],
            ['group' => PrintOption::GROUP_BINDING, 'code' => 'LAMINATING', 'label' => 'Laminating (per halaman)', 'keywords' => 'laminating,laminat', 'sort_order' => 4],

            ['group' => PrintOption::GROUP_DELIVERY, 'code' => 'POLTEKMI', 'label' => 'Antar ke Politeknik Mardira Indonesia (Majalengka)', 'keywords' => 'poltekmi,mardira,pmi', 'sort_order' => 1],
            ['group' => PrintOption::GROUP_DELIVERY, 'code' => 'POLMAN', 'label' => 'Antar ke Politeknik Manufaktur Bandung (Majalengka)', 'keywords' => 'polman,manufaktur', 'sort_order' => 2],
        ];

        foreach ($defaults as $row) {
            PrintOption::updateOrCreate(
                ['group' => $row['group'], 'code' => $row['code']],
                $row + ['is_active' => true]
            );
        }
    }
}
