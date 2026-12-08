<?php

namespace Database\Seeders;

use App\Models\PrintTariff;
use Illuminate\Database\Seeder;

class PrintTariffSeeder extends Seeder
{
    public function run(): void
    {
        $tariffs = [
            ['code' => 'BW_A4', 'name' => 'Print Hitam Putih A4', 'category' => 'PRINT', 'paper_size' => 'A4', 'color_mode' => 'BW', 'unit_label' => 'lembar', 'price' => 500, 'cost_price' => 150, 'sort_order' => 1],
            ['code' => 'COLOR_A4', 'name' => 'Print Warna A4', 'category' => 'PRINT', 'paper_size' => 'A4', 'color_mode' => 'COLOR', 'unit_label' => 'lembar', 'price' => 1500, 'cost_price' => 500, 'sort_order' => 2],
            ['code' => 'BW_F4', 'name' => 'Print Hitam Putih F4', 'category' => 'PRINT', 'paper_size' => 'F4', 'color_mode' => 'BW', 'unit_label' => 'lembar', 'price' => 600, 'cost_price' => 200, 'sort_order' => 3],
            ['code' => 'COLOR_F4', 'name' => 'Print Warna F4', 'category' => 'PRINT', 'paper_size' => 'F4', 'color_mode' => 'COLOR', 'unit_label' => 'lembar', 'price' => 1800, 'cost_price' => 600, 'sort_order' => 4],
            ['code' => 'BW_A3', 'name' => 'Print Hitam Putih A3', 'category' => 'PRINT', 'paper_size' => 'A3', 'color_mode' => 'BW', 'unit_label' => 'lembar', 'price' => 2000, 'cost_price' => 700, 'sort_order' => 5],
            ['code' => 'COLOR_A3', 'name' => 'Print Warna A3', 'category' => 'PRINT', 'paper_size' => 'A3', 'color_mode' => 'COLOR', 'unit_label' => 'lembar', 'price' => 5000, 'cost_price' => 1800, 'sort_order' => 6],
            ['code' => 'BIND_LAKBAN', 'name' => 'Jilid Lakban / Mika', 'category' => 'FINISHING', 'paper_size' => 'ANY', 'color_mode' => 'ANY', 'unit_label' => 'jilid', 'price' => 3000, 'cost_price' => 1000, 'sort_order' => 10],
            ['code' => 'BIND_SPIRAL', 'name' => 'Jilid Spiral Kawat', 'category' => 'FINISHING', 'paper_size' => 'ANY', 'color_mode' => 'ANY', 'unit_label' => 'jilid', 'price' => 10000, 'cost_price' => 4000, 'sort_order' => 11],
            ['code' => 'LAMINATING', 'name' => 'Laminating A4/F4', 'category' => 'FINISHING', 'paper_size' => 'ANY', 'color_mode' => 'ANY', 'unit_label' => 'lembar', 'price' => 4000, 'cost_price' => 1200, 'sort_order' => 12],
            ['code' => 'DELIVERY_POLTEKMI', 'name' => 'Antar Kampus Politeknik Mardira Indonesia (Majalengka)', 'category' => 'DELIVERY', 'paper_size' => 'ANY', 'color_mode' => 'ANY', 'unit_label' => 'order', 'price' => 0, 'cost_price' => 0, 'sort_order' => 20],
            ['code' => 'DELIVERY_POLMAN', 'name' => 'Antar Kampus Politeknik Manufaktur Bandung (Majalengka)', 'category' => 'DELIVERY', 'paper_size' => 'ANY', 'color_mode' => 'ANY', 'unit_label' => 'order', 'price' => 0, 'cost_price' => 0, 'sort_order' => 21],
        ];

        foreach ($tariffs as $item) {
            PrintTariff::updateOrCreate(['code' => $item['code']], $item);
        }
    }
}
