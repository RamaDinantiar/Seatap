<?php

namespace App\Support;

use App\Models\Facility;
use App\Queries\PropertySearch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Preferensi pencarian kos yang diisi pencari kos saat mendaftar atau di Profil. Dipakai untuk rekomendasi di
 * beranda dan tombol "Terapkan preferensi" di halaman cari. Alamat di sini adalah LOKASI TUJUAN (kampus, kantor,
 * atau area yang ingin dekat dengan kos), bukan alamat rumah.
 */
class SearchPreferences
{
    public const TYPES = ['putra', 'putri', 'campur'];

    public const CYCLES = [1, 3, 6, 12];

    /**
     * Validasi isian formulir, lalu kembalikan bentuk yang siap disimpan (isian kosong dibuang).
     *
     * @return array<string, mixed>
     */
    public static function fromRequest(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'location' => ['nullable', 'string', 'max:120'],
            'budget_min' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'budget_max' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'type' => ['nullable', Rule::in(self::TYPES)],
            'cycle' => ['nullable', Rule::in(self::CYCLES)],
            'move_in' => ['nullable', 'date', 'after:today', 'before_or_equal:'.today()->addYear()->toDateString()],
            'facilities' => ['nullable', 'array', 'max:8'],
            'facilities.*' => ['integer', Rule::exists('facilities', 'id')->where('is_filterable', true)],
        ], [
            'move_in.after' => 'Tanggal mulai paling cepat besok.',
            'move_in.before_or_equal' => 'Tanggal mulai paling lambat 1 tahun dari sekarang.',
            'facilities.max' => 'Pilih paling banyak 8 fasilitas.',
        ], [
            'budget_min' => 'anggaran minimal',
            'budget_max' => 'anggaran maksimal',
            'location' => 'lokasi tujuan',
        ]);

        $validator->after(function ($v) use ($request) {
            $min = (int) $request->input('budget_min');
            $max = (int) $request->input('budget_max');

            if ($min > 0 && $max > 0 && $max < $min) {
                $v->errors()->add('budget_max', 'Anggaran maksimal tidak boleh lebih kecil dari anggaran minimal.');
            }
        });

        return self::normalize($validator->validate());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        $location = trim((string) ($data['location'] ?? ''));

        return array_filter([
            'location' => $location ?: null,
            // Area (kampus/kawasan) yang dikenali dipakai sebagai titik pusat pencarian dan peta.
            'area' => $location !== '' ? PropertySearch::matchArea($location)?->slug : null,
            'budget_min' => ((int) ($data['budget_min'] ?? 0)) ?: null,
            'budget_max' => ((int) ($data['budget_max'] ?? 0)) ?: null,
            'type' => ($data['type'] ?? '') ?: null,
            'cycle' => ((int) ($data['cycle'] ?? 0)) ?: null,
            'move_in' => ($data['move_in'] ?? '') ?: null,
            'facilities' => array_values(array_map('intval', array_filter((array) ($data['facilities'] ?? [])))) ?: null,
        ], fn ($v) => $v !== null);
    }

    /**
     * Parameter URL pencarian (/cari, /akun/cari) dari preferensi.
     *
     * @param  array<string, mixed>|null  $prefs
     * @return array<string, mixed>
     */
    public static function toFilters(?array $prefs): array
    {
        if (! $prefs) {
            return [];
        }

        return array_filter([
            'area' => $prefs['area'] ?? null,
            'lokasi' => $prefs['location'] ?? null,
            'tipe' => $prefs['type'] ?? null,
            'harga_min' => $prefs['budget_min'] ?? null,
            'harga_maks' => $prefs['budget_max'] ?? null,
            'fasilitas' => $prefs['facilities'] ?? null,
        ], fn ($v) => $v !== null);
    }

    /**
     * Ringkasan singkat untuk ditampilkan ke pengguna.
     *
     * @param  array<string, mixed>|null  $prefs
     * @return list<string>
     */
    public static function summary(?array $prefs): array
    {
        if (! $prefs) {
            return [];
        }

        $rupiah = fn (int $n) => 'Rp'.number_format($n, 0, ',', '.');
        $budget = match (true) {
            isset($prefs['budget_min'], $prefs['budget_max']) => $rupiah($prefs['budget_min']).' – '.$rupiah($prefs['budget_max']),
            isset($prefs['budget_max']) => 'Maks. '.$rupiah($prefs['budget_max']),
            isset($prefs['budget_min']) => 'Mulai '.$rupiah($prefs['budget_min']),
            default => null,
        };
        $facilities = ! empty($prefs['facilities']) ? Facility::whereIn('id', $prefs['facilities'])->orderBy('name')->pluck('name')->implode(', ') : null;

        return array_values(array_filter([
            $prefs['location'] ?? null,
            $budget,
            isset($prefs['type']) ? 'Kos '.ucfirst($prefs['type']) : null,
            isset($prefs['cycle']) ? 'Bayar '.self::cycleLabel((int) $prefs['cycle']) : null,
            isset($prefs['move_in']) ? 'Mulai '.Carbon::parse($prefs['move_in'])->translatedFormat('j M Y') : null,
            $facilities,
        ]));
    }

    private static function cycleLabel(int $months): string
    {
        return match ($months) {
            1 => 'bulanan',
            12 => 'tahunan',
            default => "tiap {$months} bulan",
        };
    }
}
