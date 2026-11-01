<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Tenancy\ImportTenants;
use App\Enums\RoomStatus;
use App\Models\Room;
use App\Support\Spreadsheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Impor penghuni dari Excel/CSV: unduh template → unggah → pratinjau → simpan (PRD OWN-TEN-01 KP4). */
class TenantImportController extends OwnerController
{
    public function create(Request $request): Response
    {
        $token = (string) $request->query('pratinjau');
        $preview = $token !== '' ? $this->cachedPreview($token) : null;

        return Inertia::render('owner/tenants/import', [
            'token' => $preview ? $token : null,
            'fileName' => $preview['file'] ?? null,
            'rows' => $preview ? collect($preview['rows'])->map(fn ($r) => ['row' => $r['row'], 'ok' => $r['data'] !== null, 'errors' => $r['errors'], ...$r['display']])->all() : [],
            'result' => session('import_result'),
            'maxRows' => ImportTenants::MAX_ROWS,
        ]);
    }

    /** Template berisi kamar Tersedia milik pemilik agar nama properti & nomor kamar tinggal disalin. */
    public function template(): StreamedResponse
    {
        $rooms = Room::with(['property', 'roomType'])->whereHas('property', fn ($q) => $q->where('owner_id', auth()->id()))
            ->where('status', RoomStatus::Tersedia)->get()
            ->sort(fn ($a, $b) => strcmp($a->property->name, $b->property->name) ?: strnatcmp($a->number, $b->number));

        return Spreadsheet::download('template-impor-penghuni-seatap.xlsx', [
            'Penghuni' => ['headers' => array_values(ImportTenants::COLUMNS), 'rows' => []],
            'Kamar tersedia' => [
                'headers' => ['Properti', 'Nomor kamar', 'Tipe kamar', 'Harga per bulan'],
                'rows' => $rooms->map(fn (Room $r) => [$r->property->name, $r->number, $r->roomType?->name, $r->roomType?->monthly_price]),
                'formats' => [3 => Spreadsheet::MONEY],
            ],
            'Petunjuk' => [
                'headers' => ['Kolom', 'Wajib?', 'Keterangan', 'Contoh'],
                'rows' => [
                    ['Nama', 'Wajib', 'Nama lengkap penghuni.', 'Budi Santoso'],
                    ['Nomor WhatsApp', 'Wajib', 'Link undangan aktivasi akun dikirim ke nomor ini.', '081234567890'],
                    ['Email', 'Opsional', '', 'budi@email.com'],
                    ['Properti', 'Wajib*', 'Salin dari sheet "Kamar tersedia". *Boleh kosong bila Anda hanya punya satu properti.', 'Kos Melati'],
                    ['Nomor kamar', 'Wajib', 'Kamar harus berstatus Tersedia. Satu kamar hanya untuk satu baris.', '12'],
                    ['Tanggal mulai', 'Wajib', 'Format dd/mm/yyyy. Boleh di masa lalu untuk penghuni lama.', '15/08/2025'],
                    ['Tanggal berakhir', 'Opsional', 'Kosongkan bila sewa berjalan terus.', ''],
                    ['Tarif per bulan', 'Opsional', 'Kosong = harga tipe kamar.', '1500000'],
                    ['Durasi bayar', 'Opsional', '1, 3, 6, atau 12 bulan. Kosong = 1.', '1'],
                    ['Deposit', 'Opsional', 'Kosong = 0.', '500000'],
                    ['Deposit sudah dibayar', 'Opsional', 'ya / tidak. Kosong = ya.', 'ya'],
                    ['', '', 'Tagihan pertama lewat Seatap dimulai dari periode berikutnya yang belum berjalan. Tidak ada tagihan mundur.', ''],
                    ['', '', 'Hapus baris contoh/catatan Anda sendiri sebelum mengunggah. Baris judul jangan diubah.', ''],
                ],
            ],
        ]);
    }

    public function preview(Request $request, ImportTenants $import): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:2048', 'mimes:xlsx,csv,txt']], [
            'file.required' => 'Pilih file terlebih dahulu.',
            'file.mimes' => 'Gunakan file .xlsx atau .csv.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv';

        try {
            $rows = Spreadsheet::read($file->getRealPath(), $extension, ImportTenants::MAX_ROWS);
        } catch (\Throwable) {
            return back()->withErrors(['file' => 'File tidak bisa dibaca. Pastikan formatnya .xlsx atau .csv dari template Seatap.']);
        }

        $preview = $import->preview($request->user(), $rows);
        $token = Str::random(32);
        Cache::put($this->cacheKey($token), ['file' => $file->getClientOriginalName(), 'rows' => $preview], now()->addMinutes(30));

        return redirect()->route('owner.tenants.import', ['pratinjau' => $token]);
    }

    public function store(Request $request, ImportTenants $import): RedirectResponse
    {
        $token = (string) $request->validate(['token' => ['required', 'string']])['token'];
        $preview = $this->cachedPreview($token, pull: true);

        if (! $preview) {
            return redirect()->route('owner.tenants.import')->with('toast', ['type' => 'error', 'message' => 'Pratinjau sudah kedaluwarsa. Unggah ulang file Anda.']);
        }

        $result = $import->import($request->user(), $preview['rows']);

        return redirect()->route('owner.tenants.import')->with('import_result', $result)->with('toast', [
            'type' => $result['failed'] ? 'error' : 'success',
            'message' => "{$result['imported']} penghuni ditambahkan".($result['failed'] ? ', '.count($result['failed']).' gagal.' : '.'),
        ]);
    }

    /** @return array{file: string, rows: list<array{row: int, data: array<string, mixed>|null, errors: list<string>, display: array<string, mixed>}>}|null */
    private function cachedPreview(string $token, bool $pull = false): ?array
    {
        $key = $this->cacheKey($token);

        return $pull ? Cache::pull($key) : Cache::get($key);
    }

    /** Kunci cache terikat ke pemilik: token milik pemilik lain tidak bisa dipakai. */
    private function cacheKey(string $token): string
    {
        return 'tenant-import:'.auth()->id().':'.$token;
    }
}
