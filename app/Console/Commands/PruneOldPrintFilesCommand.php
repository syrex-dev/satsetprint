<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\PrintOrder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneOldPrintFilesCommand extends Command
{
    protected $signature = 'satset:prune-files {--days=30 : Hapus file order selesai/dibatalkan lebih lama dari N hari}';

    protected $description = 'Hapus file fisik dokumen cetak dari order COMPLETED atau CANCELLED yang sudah lama untuk menghemat disk.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $orders = PrintOrder::with('files')
            ->whereIn('status', [OrderStatus::COMPLETED->value, OrderStatus::CANCELLED->value])
            ->where('updated_at', '<', $cutoff)
            ->get();

        $deletedFiles = 0;

        foreach ($orders as $order) {
            foreach ($order->files as $file) {
                if (Storage::disk('local')->exists($file->stored_path)) {
                    Storage::disk('local')->delete($file->stored_path);
                    $deletedFiles++;
                }
            }
        }

        $this->info("Selesai: {$deletedFiles} file dokumen dari {$orders->count()} order lama berhasil dibersihkan.");

        return self::SUCCESS;
    }
}
