<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintTariff extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'paper_size',
        'color_mode',
        'unit_label',
        'price',
        'cost_price',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'cost_price' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function profitPerUnit(): int
    {
        return (int) $this->price - (int) $this->cost_price;
    }

    /**
     * Resolve linked PrintOption group + code for this tariff, if any.
     *
     * @return ?array{group: string, code: string, label: string}
     */
    public function linkedOptionDescriptor(): ?array
    {
        $code = strtoupper(trim((string) $this->code));
        $name = trim((string) $this->name);
        if ($code === '' || $name === '') {
            return null;
        }

        if ($this->category === 'FINISHING') {
            $optCode = str_starts_with($code, 'BIND_') ? substr($code, 5) : $code;

            return [
                'group' => PrintOption::GROUP_BINDING,
                'code' => $optCode,
                'label' => $name,
            ];
        }

        if ($this->category === 'DELIVERY') {
            $optCode = str_starts_with($code, 'DELIVERY_') ? substr($code, 9) : $code;
            $label = preg_match('/^Antar/i', $name)
                ? preg_replace('/^Antar\s+Kampus\s+/i', 'Antar ke ', $name)
                : "Antar ke {$name}";

            return [
                'group' => PrintOption::GROUP_DELIVERY,
                'code' => $optCode,
                'label' => (string) $label,
            ];
        }

        $paper = strtoupper(trim((string) $this->paper_size));
        $color = strtoupper(trim((string) $this->color_mode));

        // Standalone print/photo service (e.g. Pass Photo 2x3, Cetak Foto 4R) -> expose under PAPER options
        if (($paper === '' || $paper === 'ANY') && ($color === '' || $color === 'ANY')) {
            return [
                'group' => PrintOption::GROUP_PAPER,
                'code' => $code,
                'label' => $name,
            ];
        }

        return null;
    }

    public function syncLinkedOption(): void
    {
        if ($this->category === 'PRINT') {
            $paper = strtoupper(trim((string) $this->paper_size));
            $color = strtoupper(trim((string) $this->color_mode));

            if ($paper !== '' && $paper !== 'ANY') {
                $this->ensureOptionExists(PrintOption::GROUP_PAPER, $paper, $paper, strtolower($paper));
            }
            if ($color !== '' && $color !== 'ANY') {
                $defaultColorLabel = match ($color) {
                    'BW' => 'Hitam Putih',
                    'COLOR' => 'Warna',
                    default => ucwords(strtolower(str_replace('_', ' ', $color))),
                };
                $this->ensureOptionExists(PrintOption::GROUP_COLOR, $color, $defaultColorLabel, strtolower($color));
            }
        }

        $desc = $this->linkedOptionDescriptor();
        if (! $desc) {
            return;
        }

        $keywords = self::deriveKeywords($this->name, $desc['code'], $this->code);
        $existing = PrintOption::where('group', $desc['group'])
            ->where('code', $desc['code'])
            ->first();

        if ($existing) {
            $existing->update([
                'is_active' => (bool) $this->is_active,
            ]);

            return;
        }

        $nextSort = ((int) PrintOption::where('group', $desc['group'])->max('sort_order')) + 1;
        PrintOption::create([
            'group' => $desc['group'],
            'code' => $desc['code'],
            'label' => $desc['label'],
            'keywords' => $keywords,
            'sort_order' => $nextSort,
            'is_active' => (bool) $this->is_active,
        ]);
    }

    public function removeOrDeactivateLinkedOption(): void
    {
        $desc = $this->linkedOptionDescriptor();
        if (! $desc) {
            return;
        }

        $stillExists = static::where('id', '!=', $this->id)
            ->where(function ($q) use ($desc) {
                $q->where('code', $this->code)
                    ->orWhere('code', $desc['code']);
            })
            ->exists();

        if (! $stillExists) {
            PrintOption::where('group', $desc['group'])
                ->where('code', $desc['code'])
                ->delete();
        }
    }

    public static function syncAllLinkedOptions(): int
    {
        $synced = 0;
        foreach (static::orderBy('sort_order')->orderBy('id')->get() as $tariff) {
            $before = PrintOption::count();
            $tariff->syncLinkedOption();
            if (PrintOption::count() > $before) {
                $synced++;
            }
        }

        return $synced;
    }

    protected function ensureOptionExists(string $group, string $code, string $label, string $keywords): void
    {
        $exists = PrintOption::where('group', $group)->where('code', $code)->first();
        if ($exists) {
            if ($this->is_active && ! $exists->is_active) {
                $exists->update(['is_active' => true]);
            }

            return;
        }

        PrintOption::create([
            'group' => $group,
            'code' => $code,
            'label' => $label,
            'keywords' => $keywords,
            'sort_order' => ((int) PrintOption::where('group', $group)->max('sort_order')) + 1,
            'is_active' => (bool) $this->is_active,
        ]);
    }

    protected static function deriveKeywords(string $name, string $optCode, string $tariffCode): string
    {
        $cleanName = strtolower(trim((string) preg_replace('/\([^)]*\)/', '', $name)));
        $cleanName = preg_replace('/\b(?:ukuran|ukruan)\b/', '', $cleanName) ?? $cleanName;
        $cleanName = trim((string) preg_replace('/\s+/', ' ', $cleanName));

        $tokens = [];
        if ($cleanName !== '') {
            $tokens[] = $cleanName;
            $pasVariant = str_replace('pass photo', 'pas foto', $cleanName);
            if ($pasVariant !== $cleanName) {
                $tokens[] = $pasVariant;
            }
        }

        $codeSpaced = strtolower(str_replace('_', ' ', $optCode));
        if ($codeSpaced !== '') {
            $tokens[] = $codeSpaced;
        }
        if (strtoupper($tariffCode) !== strtoupper($optCode)) {
            $tokens[] = strtolower(str_replace('_', ' ', $tariffCode));
        }

        if (preg_match('/\b(\d+x\d+|\d+r)\b/i', $cleanName.' '.$optCode, $dim)) {
            $dimToken = strtolower($dim[1]);
            $tokens[] = $dimToken;
            if (str_contains($cleanName, 'foto') || str_contains($cleanName, 'photo')) {
                $tokens[] = "foto {$dimToken}";
            }
        }

        if (str_contains($cleanName, 'scan')) {
            $tokens[] = 'scan';
            $tokens[] = 'scan dokumen';
        }

        return implode(', ', array_values(array_unique(array_filter($tokens))));
    }
}
