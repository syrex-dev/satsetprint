<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\PrintOrder;
use App\Models\WaChatSession;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneOldPrintFilesCommand extends Command
{
    protected $signature = 'satset:prune-files {--days=1 : Hapus file order selesai/dibatalkan lebih lama dari N hari} {--draft-days=3 : Batalkan & bersihkan file draf terbengkalai lebih lama dari N hari}';

    protected $description = 'Hapus file fisik dokumen cetak dari order COMPLETED, CANCELLED, atau DRAFT terbengkalai untuk menghemat disk.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $draftDays = max(1, (int) $this->option('draft-days'));
        $cutoff = now()->subDays($days);
        $draftCutoff = now()->subDays($draftDays);

        $orders = PrintOrder::with('files')
            ->whereIn('status', [OrderStatus::COMPLETED->value, OrderStatus::CANCELLED->value])
            ->whereRaw('COALESCE(completed_at, updated_at) < ?', [$cutoff])
            ->get();

        $abandonedDrafts = PrintOrder::with('files')
            ->where('status', OrderStatus::DRAFT->value)
            ->where('updated_at', '<', $draftCutoff)
            ->get();

        $deletedFiles = 0;

        foreach ($orders->concat($abandonedDrafts) as $order) {
            foreach ($order->files as $file) {
                if (Storage::disk('local')->exists($file->stored_path)) {
                    Storage::disk('local')->delete($file->stored_path);
                    $deletedFiles++;
                }
            }

            $folder = "print-files/{$order->order_code}";
            if (Storage::disk('local')->exists($folder) && empty(Storage::disk('local')->files($folder))) {
                Storage::disk('local')->deleteDirectory($folder);
            }

            if ($order->status === OrderStatus::DRAFT) {
                $order->update(['status' => OrderStatus::CANCELLED]);
                WaChatSession::where('active_order_id', $order->id)
                    ->where('state', '!=', 'HUMAN_HANDOFF')
                    ->update(['state' => 'IDLE', 'active_order_id' => null]);
            }
        }

        $this->info("Selesai: {$deletedFiles} file dokumen dari {$orders->count()} order lama dan {$abandonedDrafts->count()} draf terbengkalai dibersihkan.");

        return self::SUCCESS;
    }
}
