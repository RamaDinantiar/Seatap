<?php

namespace App\Actions\Tenancy;

use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Impor penghuni lama dari file Excel/CSV berdasarkan template (PRD OWN-TEN-01 KP4).
 *
 * Dua langkah: `preview()` memeriksa setiap baris tanpa menyimpan apa pun, lalu `import()` menyimpan baris yang lolos
 * satu per satu lewat AddManualTenant (aturan yang sama dengan form tambah penghuni; baris gagal tidak menggagalkan baris lain).
 */
class ImportTenants
{
    public const MAX_ROWS = 200;

    /** Judul kolom template. Kunci = hasil normalisasi judul oleh Spreadsheet::read(). */
    public const COLUMNS = [
        'nama' => 'Nama',
        'nomor_whatsapp' => 'Nomor WhatsApp',
        'email' => 'Email',
        'properti' => 'Properti',
        'nomor_kamar' => 'Nomor kamar',
        'tanggal_mulai' => 'Tanggal mulai (dd/mm/yyyy)',
        'tanggal_berakhir' => 'Tanggal berakhir (dd/mm/yyyy)',
        'tarif_per_bulan' => 'Tarif per bulan',
        'durasi_bayar' => 'Durasi bayar (1/3/6/12 bulan)',
        'deposit' => 'Deposit',
        'deposit_sudah_dibayar' => 'Deposit sudah dibayar (ya/tidak)',
    ];

    public function __construct(private AddManualTenant $add) {}

    /**
     * @param  list<array<string, mixed>>  $rows  hasil Spreadsheet::read()
     * @return list<array{row: int, data: array<string, mixed>|null, errors: list<string>, display: array<string, mixed>}>
     */
    public function preview(User $owner, array $rows): array
    {
        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'File kosong atau judul kolom tidak sesuai template.']);
        }

        if (! array_key_exists('nama', $rows[0]) || ! array_key_exists('nomor_kamar', $rows[0])) {
            throw ValidationException::withMessages(['file' => 'Judul kolom tidak dikenali. Gunakan template dari Seatap tanpa mengubah baris judul.']);
        }

        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => 'Maksimal '.self::MAX_ROWS.' penghuni per file. Bagi file menjadi beberapa bagian.']);
        }

        $properties = Property::where('owner_id', $owner->id)->get(['id', 'name']);
        $rooms = Room::with('roomType')->whereIn('property_id', $properties->pluck('id'))->get()->groupBy('property_id');
        $seenRooms = [];
        $seenPhones = [];
        $result = [];

        foreach ($rows as $raw) {
            $errors = [];
            $propertyName = self::text($raw['properti'] ?? null);
            $property = $propertyName === null && $properties->count() === 1
                ? $properties->first()
                : $properties->first(fn ($p) => mb_strtolower(trim($p->name)) === mb_strtolower((string) $propertyName));

            $roomNumber = self::text($raw['nomor_kamar'] ?? null);
            /** @var Room|null $room */
            $room = $property ? ($rooms[$property->id] ?? collect())->first(fn (Room $r) => mb_strtolower($r->number) === mb_strtolower((string) $roomNumber)) : null;

            $data = [
                'name' => self::text($raw['nama'] ?? null),
                'phone' => Phone::normalize(self::text($raw['nomor_whatsapp'] ?? null)),
                'email' => ($email = self::text($raw['email'] ?? null)) ? strtolower($email) : null,
                'room_id' => $room?->id,
                'start_date' => self::date($raw['tanggal_mulai'] ?? null),
                'end_date' => self::date($raw['tanggal_berakhir'] ?? null),
                'rent_amount' => self::money($raw['tarif_per_bulan'] ?? null) ?? $room?->roomType?->monthly_price,
                'billing_cycle_months' => (int) (self::money($raw['durasi_bayar'] ?? null) ?? 1),
                'deposit_amount' => self::money($raw['deposit'] ?? null) ?? 0,
                'deposit_status' => in_array(mb_strtolower((string) self::text($raw['deposit_sudah_dibayar'] ?? null)), ['tidak', 'belum', 'no', 'n'], true) ? 'belum_dibayar' : 'dibayar',
                'gender' => null,
                'emergency_contact_name' => null, 'emergency_contact_phone' => null, 'emergency_contact_relation' => null,
            ];

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['nullable', 'email', 'max:255'],
                'start_date' => ['required'],
                'rent_amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
                'billing_cycle_months' => ['in:1,3,6,12'],
                'deposit_amount' => ['integer', 'min:0', 'max:1000000000'],
            ], [
                'name.required' => 'Nama wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'start_date.required' => 'Tanggal mulai wajib diisi dengan format dd/mm/yyyy.',
                'rent_amount.required' => 'Tarif per bulan wajib diisi.',
                'billing_cycle_months.in' => 'Durasi bayar harus 1, 3, 6, atau 12.',
            ]);
            $errors = array_values($validator->errors()->all());

            if (! $data['phone']) {
                $errors[] = 'Nomor WhatsApp kosong atau tidak valid (gunakan 08xxxxxxxxxx).';
            } elseif (isset($seenPhones[$data['phone']])) {
                $errors[] = "Nomor WhatsApp sama dengan baris {$seenPhones[$data['phone']]}.";
            }

            if (! $property) {
                $errors[] = $propertyName === null ? 'Kolom Properti wajib diisi.' : "Properti \"{$propertyName}\" tidak ditemukan.";
            } elseif (! $room) {
                $errors[] = $roomNumber === null ? 'Nomor kamar wajib diisi.' : "Kamar {$roomNumber} tidak ada di {$property->name}.";
            } elseif ($room->status !== RoomStatus::Tersedia) {
                $errors[] = "Kamar {$room->number} berstatus {$room->status->label()}, bukan Tersedia.";
            } elseif (isset($seenRooms[$room->id])) {
                $errors[] = "Kamar {$room->number} sudah dipakai di baris {$seenRooms[$room->id]}.";
            }

            if ($data['end_date'] && $data['start_date'] && $data['end_date'] <= $data['start_date']) {
                $errors[] = 'Tanggal berakhir harus setelah tanggal mulai.';
            }

            if ($data['start_date'] && $errors === []) {
                $data['first_period_start'] = self::defaultFirstPeriod(CarbonImmutable::parse($data['start_date']), $data['billing_cycle_months']);

                if ($data['end_date'] && $data['first_period_start'] > $data['end_date']) {
                    $errors[] = 'Masa sewa sudah berakhir sebelum periode tagihan berikutnya.';
                }
            }

            if ($room && $errors === []) {
                $seenRooms[$room->id] = $raw['_row'];
            }
            if ($data['phone'] && ! isset($seenPhones[$data['phone']])) {
                $seenPhones[$data['phone']] = $raw['_row'];
            }

            $result[] = [
                'row' => (int) $raw['_row'],
                'data' => $errors === [] ? $data : null,
                'errors' => $errors,
                'display' => [
                    'name' => $data['name'] ?? self::text($raw['nama'] ?? null),
                    'phone' => $data['phone'] ? Phone::mask($data['phone']) : self::text($raw['nomor_whatsapp'] ?? null),
                    'room' => trim(($property->name ?? $propertyName ?? '').' · Kamar '.($roomNumber ?? '–'), ' ·'),
                    'start_date' => $data['start_date'],
                    'rent_amount' => $data['rent_amount'],
                    'cycle' => $data['billing_cycle_months'],
                    'first_period' => $data['first_period_start'] ?? null,
                ],
            ];
        }

        return $result;
    }

    /**
     * @param  list<array{row: int, data: array<string, mixed>|null, errors: list<string>, display: array<string, mixed>}>  $preview
     * @return array{imported: int, failed: list<array{row: int, name: ?string, message: string}>}
     */
    public function import(User $owner, array $preview): array
    {
        $imported = 0;
        $failed = [];

        foreach ($preview as $item) {
            if ($item['data'] === null) {
                continue;
            }

            try {
                $this->add->handle($owner, $item['data']);
                $imported++;
            } catch (ValidationException $e) {
                $failed[] = ['row' => $item['row'], 'name' => $item['display']['name'], 'message' => collect($e->errors())->flatten()->first() ?? 'Data tidak valid.'];
            } catch (Throwable $e) {
                report($e);
                $failed[] = ['row' => $item['row'], 'name' => $item['display']['name'], 'message' => 'Gagal disimpan. Coba tambahkan penghuni ini lewat form.'];
            }
        }

        return ['imported' => $imported, 'failed' => $failed];
    }

    /** Periode tagihan pertama bawaan: periode pertama yang belum dimulai (sama dengan form tambah penghuni). */
    private static function defaultFirstPeriod(CarbonImmutable $start, int $cycle): string
    {
        /** @var Collection<int, CarbonImmutable> $options */
        $options = collect(AddManualTenant::firstPeriodOptions($start, $cycle));

        return ($options->first(fn ($d) => $d->gte(today())) ?? $options->first())->toDateString();
    }

    private static function text(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('d/m/Y');
        }

        if (is_float($value) && floor($value) === $value) {
            $value = (string) (int) $value;
        }

        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value === '' ? null : $value;
    }

    private static function date(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->toDateString();
        }

        $value = self::text($value);

        if ($value === null) {
            return null;
        }

        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y', 'j/n/Y'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $value);
            } catch (Throwable) {
                continue;
            }

            if ($date && $date->format($format) === $value) {
                return $date->toDateString();
            }
        }

        return null;
    }

    /** "Rp 1.500.000" / "1500000" / 1500000.0 → 1500000. */
    private static function money(mixed $value): ?int
    {
        if (is_int($value) || is_float($value)) {
            return (int) round($value);
        }

        $digits = preg_replace('/\D+/', '', (string) self::text($value)) ?? '';

        return $digits === '' ? null : (int) $digits;
    }
}
