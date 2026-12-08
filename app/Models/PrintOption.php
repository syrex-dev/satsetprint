<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class PrintOption extends Model
{
    public const GROUP_PAPER = 'PAPER';

    public const GROUP_COLOR = 'COLOR';

    public const GROUP_BINDING = 'BINDING';

    public const GROUP_DELIVERY = 'DELIVERY';

    protected $fillable = [
        'group',
        'code',
        'label',
        'keywords',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array<string, array{title: string, desc: string, placeholder_code: string, placeholder_label: string}>
     */
    public static function groupMeta(): array
    {
        return [
            self::GROUP_PAPER => [
                'title' => 'Ukuran Kertas / Media',
                'desc' => 'Muncul di dropdown Kertas pada Kalkulator Web, Buat Order, Edit Order, dan Tambah Tarif.',
                'placeholder_code' => 'A5 / 4R / 2X3',
                'placeholder_label' => 'Cetak Foto 4R',
            ],
            self::GROUP_COLOR => [
                'title' => 'Mode Warna / Jenis Cetak',
                'desc' => 'Muncul di dropdown Warna pada Kalkulator Web, Form Order, dan Tambah Tarif.',
                'placeholder_code' => 'GLOSSY',
                'placeholder_label' => 'Foto Glossy',
            ],
            self::GROUP_BINDING => [
                'title' => 'Finishing / Jilid',
                'desc' => 'Muncul di dropdown Finishing / Jilid pada Kalkulator Web dan Form Order.',
                'placeholder_code' => 'STAPLES',
                'placeholder_label' => 'Steples Tengah',
            ],
            self::GROUP_DELIVERY => [
                'title' => 'Tujuan Pengantaran / Kampus',
                'desc' => 'Muncul di dropdown Pengambilan / Antar Kampus (selain Ambil di Toko & Alamat Lain).',
                'placeholder_code' => 'UNMA',
                'placeholder_label' => 'Antar ke Universitas Majalengka',
            ],
        ];
    }

    /**
     * @return Collection<int, PrintOption>
     */
    public static function activeFor(string $group): Collection
    {
        return static::where('group', $group)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<int, string>
     */
    public static function codesFor(string $group): array
    {
        $codes = static::where('group', $group)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('code')
            ->all();

        if (! empty($codes)) {
            return $codes;
        }

        return match ($group) {
            self::GROUP_PAPER => ['A4', 'F4', 'A3'],
            self::GROUP_COLOR => ['BW', 'COLOR'],
            self::GROUP_BINDING => ['NONE', 'LAKBAN', 'SPIRAL', 'LAMINATING'],
            self::GROUP_DELIVERY => ['POLTEKMI', 'POLMAN'],
            default => [],
        };
    }

    public static function labelFor(string $group, ?string $code, ?string $fallback = null): string
    {
        $clean = strtoupper(trim((string) $code));
        if ($clean === '') {
            return $fallback ?? '';
        }

        $found = static::where('group', $group)->where('code', $clean)->value('label');

        return $found ?: ($fallback ?? $clean);
    }

    /**
     * @return array<int, string>
     */
    public function keywordList(): array
    {
        $raw = strtolower(trim((string) $this->keywords));
        $parts = $raw !== '' ? array_map('trim', explode(',', $raw)) : [];
        $parts[] = strtolower($this->code);

        return array_values(array_unique(array_filter($parts, fn (string $k) => $k !== '')));
    }
}
