<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrintOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOptionController extends Controller
{
    public function index(Request $request): View
    {
        $groupMeta = PrintOption::groupMeta();
        $activeGroup = strtoupper((string) $request->query('group', PrintOption::GROUP_PAPER));
        if (! array_key_exists($activeGroup, $groupMeta)) {
            $activeGroup = PrintOption::GROUP_PAPER;
        }

        $optionsByGroup = PrintOption::orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('group');

        return view('admin.options', [
            'groupMeta' => $groupMeta,
            'activeGroup' => $activeGroup,
            'optionsByGroup' => $optionsByGroup,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validGroups = array_keys(PrintOption::groupMeta());

        $validated = $request->validate([
            'group' => ['required', 'string', Rule::in($validGroups)],
            'code' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('print_options', 'code')->where(fn ($q) => $q->where('group', $request->input('group'))),
            ],
            'label' => ['required', 'string', 'max:100'],
            'keywords' => ['nullable', 'string', 'max:255'],
        ]);

        $group = strtoupper($validated['group']);
        $nextOrder = ((int) PrintOption::where('group', $group)->max('sort_order')) + 1;

        PrintOption::create([
            'group' => $group,
            'code' => strtoupper(trim($validated['code'])),
            'label' => trim($validated['label']),
            'keywords' => trim((string) ($validated['keywords'] ?? '')) ?: strtolower(trim($validated['label'])),
            'sort_order' => $nextOrder,
            'is_active' => true,
        ]);

        return redirect()->route('admin.options.index', ['group' => $group])
            ->with('success', "Pilihan \"{$validated['label']}\" berhasil ditambahkan ke dropdown.");
    }

    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'active_group' => ['nullable', 'string'],
            'options' => ['required', 'array'],
            'options.*.label' => ['required', 'string', 'max:100'],
            'options.*.keywords' => ['nullable', 'string', 'max:255'],
            'options.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'options.*.is_active' => ['nullable', 'boolean'],
        ]);

        $rows = $validated['options'];
        $existing = PrintOption::whereIn('id', array_keys($rows))->get()->keyBy('id');
        $updated = 0;

        DB::transaction(function () use ($rows, $existing, &$updated): void {
            foreach ($rows as $id => $row) {
                $opt = $existing->get((int) $id);
                if (! $opt) {
                    continue;
                }

                $opt->fill([
                    'label' => trim($row['label']),
                    'keywords' => trim((string) ($row['keywords'] ?? '')) ?: null,
                    'sort_order' => (int) ($row['sort_order'] ?? $opt->sort_order),
                    'is_active' => ! empty($row['is_active']),
                ]);

                if ($opt->isDirty()) {
                    $opt->save();
                    $updated++;
                }
            }
        });

        $group = strtoupper((string) ($validated['active_group'] ?? PrintOption::GROUP_PAPER));
        if (! array_key_exists($group, PrintOption::groupMeta())) {
            $group = PrintOption::GROUP_PAPER;
        }

        $msg = $updated > 0
            ? "{$updated} pilihan dropdown berhasil diperbarui."
            : 'Semua pilihan dropdown sudah tersimpan.';

        return redirect()->route('admin.options.index', ['group' => $group])->with('success', $msg);
    }

    public function destroy(PrintOption $option): RedirectResponse
    {
        $label = $option->label;
        $group = $option->group;
        $option->delete();

        return redirect()->route('admin.options.index', ['group' => $group])
            ->with('success', "Pilihan \"{$label}\" berhasil dihapus.");
    }
}
