<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrintTariff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminTariffController extends Controller
{
    public function index(): View
    {
        return view('admin.tariffs', [
            'tariffs' => PrintTariff::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, PrintTariff $tariff): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'integer', 'min:0'],
            'cost_price' => ['nullable', 'integer', 'min:0'],
            'unit_label' => ['required', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $tariff->update([
            'name' => $validated['name'],
            'price' => $validated['price'],
            'cost_price' => (int) ($validated['cost_price'] ?? 0),
            'unit_label' => $validated['unit_label'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Tarif \"{$tariff->name}\" berhasil diperbarui.");
    }

    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tariffs' => ['required', 'array'],
            'tariffs.*.name' => ['required', 'string', 'max:100'],
            'tariffs.*.price' => ['required', 'integer', 'min:0'],
            'tariffs.*.cost_price' => ['nullable', 'integer', 'min:0'],
            'tariffs.*.unit_label' => ['required', 'string', 'max:30'],
            'tariffs.*.is_active' => ['nullable', 'boolean'],
        ]);

        $rows = $validated['tariffs'];
        $existing = PrintTariff::whereIn('id', array_keys($rows))->get()->keyBy('id');
        $updatedCount = 0;

        DB::transaction(function () use ($rows, $existing, &$updatedCount): void {
            foreach ($rows as $id => $row) {
                $tariff = $existing->get((int) $id);
                if (! $tariff) {
                    continue;
                }

                $tariff->fill([
                    'name' => $row['name'],
                    'price' => (int) $row['price'],
                    'cost_price' => (int) ($row['cost_price'] ?? 0),
                    'unit_label' => $row['unit_label'],
                    'is_active' => ! empty($row['is_active']),
                ]);

                if ($tariff->isDirty()) {
                    $tariff->save();
                    $updatedCount++;
                }
            }
        });

        $message = $updatedCount > 0
            ? "{$updatedCount} tarif berhasil diperbarui sekaligus."
            : 'Semua tarif sudah tersimpan (tidak ada perubahan).';

        return back()->with('success', $message);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:print_tariffs,code'],
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', 'in:PRINT,FINISHING,DELIVERY'],
            'paper_size' => ['nullable', 'string', 'max:20'],
            'color_mode' => ['nullable', 'string', 'max:20'],
            'unit_label' => ['required', 'string', 'max:30'],
            'price' => ['required', 'integer', 'min:0'],
            'cost_price' => ['nullable', 'integer', 'min:0'],
        ]);

        PrintTariff::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'category' => $validated['category'],
            'paper_size' => $validated['paper_size'] ?: 'ANY',
            'color_mode' => $validated['color_mode'] ?: 'ANY',
            'unit_label' => $validated['unit_label'],
            'price' => $validated['price'],
            'cost_price' => (int) ($validated['cost_price'] ?? 0),
            'is_active' => true,
            'sort_order' => 50,
        ]);

        return back()->with('success', 'Tarif baru berhasil ditambahkan.');
    }

    public function destroy(PrintTariff $tariff): RedirectResponse
    {
        $name = $tariff->name;
        $tariff->delete();

        return back()->with('success', "Tarif \"{$name}\" berhasil dihapus.");
    }
}
