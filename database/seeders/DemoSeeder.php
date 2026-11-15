<?php

namespace Database\Seeders;

use App\Actions\Billing\CreateInvoice;
use App\Enums\AccountType;
use App\Enums\ApplicationStatus;
use App\Enums\ComplaintStatus;
use App\Enums\DepositStatus;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentStatus;
use App\Enums\PropertyStatus;
use App\Enums\RoomStatus;
use App\Enums\TenancyStatus;
use App\Models\Area;
use App\Models\Complaint;
use App\Models\Expense;
use App\Models\Facility;
use App\Models\Property;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use App\Support\BillingCalendar;
use App\Support\DocumentNumber;
use App\Support\GeoPrivacy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data demo (non-produksi). Akun:
 *  - Pemilik: sri@seatap.test / password1
 *  - Penghuni: dimas@seatap.test / password1
 *  - Pencari:  rina@seatap.test / password1
 */
class DemoSeeder extends Seeder
{
    private CreateInvoice $createInvoice;

    private int $phoneSeq = 100;

    public function run(): void
    {
        mt_srand(42);
        $this->createInvoice = app(CreateInvoice::class);

        $sri = $this->owner('Sri Wahyuni', 'sri@seatap.test', '+6281234566789', 'Kos Bu Sri', 'aktif');
        $budi = $this->owner('Budi Santoso', 'budi@seatap.test', '+6281298765432', null, 'aktif');

        $areas = Area::pluck('id', 'slug');
        $a = fn (string $slug) => Area::where('slug', $slug)->first();

        $melati = $this->property($sri, 'Kos Melati Depok', 'putri', $a('sekitar-ui-depok'), [-6.36020, 106.83285], 'Jl. Margonda Raya', 'Pondok Cina', 'Beji', ['kos-1', 'kos-5', 'kos-6', 'kos-7'], false, [
            ['Kamar AC + KM Dalam', 12, 1450000, 16500000, [1 => ['01', '02', '03', '04', '05', '06'], 2 => ['07', '08', '09', '10', '11', '12']], ['AC', 'Kamar mandi dalam', 'Kasur', 'Lemari', 'Meja & kursi', 'Jendela']],
            ['Kamar Kipas', 9, 950000, null, [3 => ['14', '15', '16', '17', '18', '19']], ['Kipas angin', 'Kasur', 'Lemari', 'Meja & kursi']],
        ]);
        $mawar = $this->property($sri, 'Kos Mawar Margonda', 'campur', $a('sekitar-ui-depok'), [-6.36061, 106.83572], 'Jl. Kober', 'Pondok Cina', 'Beji', ['kos-2', 'kos-8', 'kos-6'], false, [
            ['Kamar Standar', 10, 1200000, 13800000, [1 => ['A-01', 'A-02', 'A-03', 'A-04', 'A-05', 'A-06'], 2 => ['B-01', 'B-02', 'B-03', 'B-04', 'B-05', 'B-06']], ['AC', 'Kasur', 'Lemari', 'Kamar mandi dalam']],
        ]);

        $this->property($budi, 'Kos Cendana Kosambi', 'campur', $a('sekitar-itpln-jakarta'), [-6.16480, 106.72514], 'Jl. Duri Kosambi Raya', 'Duri Kosambi', 'Cengkareng', ['kos-4', 'kos-5', 'kos-7'], false, [
            ['Kamar Mandi Dalam', 15, 1500000, null, [1 => ['101', '102', '103', '104', '105'], 2 => ['201', '202', '203', '204', '205']], ['AC', 'Kamar mandi dalam', 'Kasur', 'Lemari', 'Water heater']],
        ], occupiedRatio: 0.6);
        $this->property($budi, 'Kos Pondok Randu', 'putra', $a('sekitar-itpln-jakarta'), [-6.17482, 106.72534], 'Jl. Pondok Randu Raya', 'Duri Kosambi', 'Cengkareng', ['kos-1', 'kos-6', 'kos-8'], false, [
            ['Kamar Reguler', 9, 1100000, null, [1 => ['1', '2', '3', '4', '5', '6', '7', '8']], ['Kipas angin', 'Kasur', 'Lemari']],
            ['Kamar AC', 12, 1400000, 15600000, [2 => ['9', '10', '11', '12']], ['AC', 'Kasur', 'Lemari', 'Kamar mandi dalam']],
        ], occupiedRatio: 0.7);
        $this->property($budi, 'Kos Kenanga UI', 'putri', $a('sekitar-ui-depok'), [-6.36705, 106.81760], 'Jl. Palakali', 'Kukusan', 'Beji', ['kos-7', 'kos-2', 'kos-5'], false, [
            ['Kamar Standar', 9, 1100000, null, [1 => ['1', '2', '3', '4', '5', '6', '7', '8']], ['Kipas angin', 'Kasur', 'Lemari', 'Meja & kursi']],
        ], occupiedRatio: 0.6);
        $this->property($budi, 'Wisma Kukusan', 'putra', $a('sekitar-ui-depok'), [-6.36018, 106.82179], 'Jl. Haji Amat', 'Kukusan', 'Beji', ['kos-4', 'kos-1', 'kos-6'], false, [
            ['Kamar AC', 12, 1350000, 15000000, [1 => ['A1', 'A2', 'A3', 'A4', 'A5', 'A6'], 2 => ['B1', 'B2', 'B3', 'B4']], ['AC', 'Kamar mandi dalam', 'Kasur', 'Lemari']],
        ], occupiedRatio: 0.7);
        $this->property($budi, 'Studio Kemiri Muka', 'campur', $a('sekitar-ui-depok'), [-6.37874, 106.83095], 'Jl. Margonda Raya', 'Kemiri Muka', 'Beji', ['kos-8', 'kos-3', 'kos-5'], true, [
            ['Studio', 16, 2200000, 25000000, [1 => ['101', '102', '103', '104', '105', '106'], 2 => ['201', '202', '203', '204', '205', '206']], ['AC', 'Kamar mandi dalam', 'Water heater', 'Kasur', 'Lemari', 'TV']],
        ], occupiedRatio: 0.5);
        $this->property($budi, 'Kos Sawo Kukusan', 'putri', $a('sekitar-ui-depok'), [-6.37416, 106.81205], 'Jl. Sawo', 'Kukusan', 'Beji', ['kos-6', 'kos-7', 'kos-2'], false, [
            ['Kamar Kipas', 8, 850000, null, [1 => ['1', '2', '3', '4', '5', '6']], ['Kipas angin', 'Kasur', 'Lemari']],
        ], occupiedRatio: 0.5);
        $this->property($budi, 'Kos Anggrek Melawai', 'putri', $a('sekitar-blok-m'), [-6.24589, 106.80190], 'Jl. Melawai Raya', 'Melawai', 'Kebayoran Baru', ['kos-2', 'kos-5', 'kos-7'], true, [
            ['Studio Eksklusif', 18, 2750000, 31500000, [1 => ['S1', 'S2', 'S3', 'S4', 'S5', 'S6']], ['AC', 'Kamar mandi dalam', 'Water heater', 'Kasur', 'Lemari', 'TV', 'Meja & kursi']],
        ], occupiedRatio: 0.5);
        $this->property($budi, 'Kos Griya Serpong', 'campur', $a('sekitar-bsd'), [-6.30872, 106.67382], 'Jl. Pahlawan Seribu', 'Lengkong Gudang', 'Serpong', ['kos-3', 'kos-8', 'kos-6'], false, [
            ['Kamar AC', 14, 1650000, null, [1 => ['1', '2', '3', '4', '5', '6', '7', '8']], ['AC', 'Kamar mandi dalam', 'Kasur', 'Lemari']],
        ], occupiedRatio: 0.6);
        $this->property($budi, 'Kos Sukabirus', 'putra', $a('sekitar-telkom-university'), [-6.98162, 107.62912], 'Jl. Sukabirus', 'Citeureup', 'Dayeuhkolot', ['kos-3', 'kos-4', 'kos-7'], false, [
            ['Kamar Reguler', 9, 850000, 9600000, [1 => ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10']], ['Kipas angin', 'Kasur', 'Lemari', 'Meja & kursi']],
        ], occupiedRatio: 0.5);
        $this->property($budi, 'Kos Ciwaru', 'putri', $a('sekitar-untirta'), [-6.12682, 106.16425], 'Jl. Ciwaru II', 'Cipare', 'Serang', ['kos-2', 'kos-1', 'kos-5'], false, [
            ['Kamar Standar', 9, 750000, null, [1 => ['1', '2', '3', '4', '5', '6', '7', '8']], ['Kipas angin', 'Kasur', 'Lemari']],
        ], occupiedRatio: 0.4);

        // Penghuni utama untuk demo portal penghuni: Dimas di Kamar 12 Kos Melati sejak 5 Mar 2026.
        $dimas = $this->tenant('Dimas Pratama', 'dimas@seatap.test', '+6281211116789', 'laki_laki', 'pekerja', 'PT Sinar Abadi');
        $kamar12 = $melati->rooms()->where('number', '12')->first();
        $dimasTenancy = $this->tenancy($dimas, $kamar12, CarbonImmutable::parse('2026-03-05'), currentPaid: false, overdueChance: 0);

        // Penghuni lain untuk properti Bu Sri.
        $names = ['Ayu Lestari', 'Putri Ramadhani', 'Nadia Safitri', 'Citra Maharani', 'Dewi Anggraini', 'Fitri Handayani', 'Indah Permata', 'Siti Nurhaliza',
            'Rizky Ramadhan', 'Andi Saputra', 'Fajar Nugroho', 'Yoga Prasetyo', 'Bayu Wicaksono', 'Galih Pratama', 'Hendra Wijaya', 'Ilham Maulana',
            'Kevin Halim', 'Lukman Hakim', 'Maya Sari', 'Nina Kurnia', 'Oktaviani Putri', 'Rani Puspita', 'Salsabila Zahra'];
        $nameIndex = 0;
        $sriRooms = Room::whereIn('property_id', [$melati->id, $mawar->id])->where('status', RoomStatus::Tersedia)->with('property')->get()->sortBy(fn () => mt_rand())->values(); // acak dengan mt_srand(42): data demo sama setiap kali (tes stabil)
        foreach ($sriRooms->take(21) as $i => $room) {
            $name = $names[$nameIndex++];
            $female = $nameIndex <= 8 || in_array($name, ['Maya Sari', 'Nina Kurnia', 'Oktaviani Putri', 'Rani Puspita', 'Salsabila Zahra'], true);
            if ($room->property->gender_type->value === 'putri' && ! $female) {
                $name = ['Maya Sari', 'Nina Kurnia', 'Oktaviani Putri', 'Rani Puspita', 'Salsabila Zahra', 'Intan Sari', 'Wulan Dari', 'Yuni Astuti'][$i % 8].' '.Str::upper(Str::random(1)).'.';
                $female = true;
            }
            $tenant = $this->tenant($name, Str::slug($name, '.').$i.'@seatap.test', null, $female ? 'perempuan' : 'laki_laki', $i % 3 ? 'mahasiswa' : 'pekerja', $i % 3 ? 'Universitas Indonesia' : 'Swasta');
            $start = CarbonImmutable::parse('2025-08-01')->addDays(mt_rand(0, 420));
            $this->tenancy($tenant, $room, $start, currentPaid: mt_rand(0, 100) < 55, overdueChance: 14);
        }
        // Satu kamar maintenance.
        Room::where('property_id', $mawar->id)->where('status', RoomStatus::Tersedia)->first()?->update(['status' => RoomStatus::Maintenance]);

        // Satu penghunian berakhir dalam 30 hari.
        Tenancy::where('property_id', $melati->id)->where('tenant_id', '!=', $dimas->id)->where('status', TenancyStatus::Aktif)->first()
            ?->update(['end_date' => CarbonImmutable::parse('2026-11-15')]);

        $this->expenses($sri, [$melati, $mawar]);
        $this->complaints($dimasTenancy, $sri);

        // Pencari kos dengan pengajuan aktif.
        $rina = $this->tenant('Rina Putri', 'rina@seatap.test', '+6281277776789', 'perempuan', 'mahasiswa', 'Universitas Indonesia');
        $acType = $melati->roomTypes()->first();
        RentalApplication::create([
            'number' => DocumentNumber::next('AJU', 'rental_applications'),
            'applicant_id' => $rina->id,
            'owner_id' => $sri->id,
            'property_id' => $melati->id,
            'room_type_id' => $acType->id,
            'move_in_date' => now()->addDays(5)->toDateString(),
            'billing_cycle_months' => 1,
            'quoted_rent_amount' => $acType->monthly_price,
            'quoted_deposit_amount' => $melati->deposit_amount,
            'message' => 'Halo Bu, saya mahasiswi baru UI. Apakah bisa survei hari Sabtu?',
            'status' => ApplicationStatus::Diajukan,
            'response_deadline_at' => now()->addHours(52),
            'created_at' => now()->subHours(20),
        ]);
        $rina->favorites()->attach([$melati->id => ['created_at' => now()], $mawar->id => ['created_at' => now()]]);

        // Pengajuan kedua dari pencari lain.
        $tia = $this->tenant('Tia Amelia', 'tia@seatap.test', null, 'perempuan', 'mahasiswa', 'Universitas Gunadarma');
        RentalApplication::create([
            'number' => DocumentNumber::next('AJU', 'rental_applications'),
            'applicant_id' => $tia->id,
            'owner_id' => $sri->id,
            'property_id' => $melati->id,
            'room_type_id' => $melati->roomTypes()->skip(1)->first()->id,
            'move_in_date' => now()->addDays(2)->toDateString(),
            'billing_cycle_months' => 3,
            'quoted_rent_amount' => 950000 * 3,
            'quoted_deposit_amount' => $melati->deposit_amount,
            'status' => ApplicationStatus::Diajukan,
            'response_deadline_at' => now()->addHours(65),
            'created_at' => now()->subHours(7),
        ]);

        $this->occupancyHistory(120);
    }

    /**
     * Riwayat snapshot okupansi untuk demo laporan. Di produksi snapshot dibuat job harian 23.55 sejak hari pertama.
     * Properti dengan data penghunian: kamar terisi dihitung dari penghunian yang berjalan di tanggal itu.
     * Properti tanpa data penghunian: angka sekarang dengan sedikit variasi di masa lalu.
     */
    private function occupancyHistory(int $days): void
    {
        $rows = [];

        foreach (Property::with('rooms')->get() as $property) {
            $total = $property->rooms->count();
            $maintenance = $property->rooms->where('status', RoomStatus::Maintenance)->count();
            $tenancies = Tenancy::where('property_id', $property->id)->whereIn('status', [TenancyStatus::Aktif, TenancyStatus::Berakhir])->get(['start_date', 'end_date']);
            $current = $property->rooms->where('status', RoomStatus::Terisi)->count();

            for ($d = $days; $d >= 1; $d--) {
                $date = today()->subDays($d);
                $occupied = $tenancies->isNotEmpty()
                    ? $tenancies->filter(fn ($t) => $t->start_date->lte($date) && (! $t->end_date || $t->end_date->gte($date)))->count()
                    : max(0, $current - (int) floor($d / 30) + mt_rand(-1, 0));
                $occupied = min($occupied, $total - $maintenance);

                $rows[] = [
                    'property_id' => $property->id,
                    'snapshot_date' => $date->toDateString(),
                    'total_rooms' => $total,
                    'available_rooms' => $total - $maintenance - $occupied,
                    'reserved_rooms' => 0,
                    'occupied_rooms' => $occupied,
                    'maintenance_rooms' => $maintenance,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('occupancy_snapshots')->insert($chunk);
        }
    }

    private function owner(string $name, string $email, string $phone, ?string $business, string $kyc): User
    {
        $user = User::create([
            'account_type' => AccountType::Pemilik,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => 'password1',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'created_at' => '2025-06-01',
        ]);
        $user->ownerProfile()->create([
            'business_name' => $business,
            'kyc_status' => $kyc,
            'xendit_sub_account_id' => 'sim_'.Str::lower(Str::random(12)),
            'enabled_payment_methods' => ['QRIS', 'VA_BCA', 'VA_BNI', 'VA_BRI', 'VA_MANDIRI', 'OVO', 'DANA', 'SHOPEEPAY'],
            'whatsapp_contact_enabled' => true,
            'onboarding_completed_at' => now(),
        ]);

        return $user;
    }

    private function tenant(string $name, string $email, ?string $phone, string $gender, string $occupation, string $institution): User
    {
        $user = User::create([
            'account_type' => AccountType::Penyewa,
            'name' => $name,
            'email' => $email,
            'phone' => $phone ?? '+62812'.str_pad((string) $this->phoneSeq++, 7, '0', STR_PAD_LEFT),
            'password' => 'password1',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
        $user->tenantProfile()->create([
            'gender' => $gender,
            'occupation' => $occupation,
            'institution' => $institution,
            'emergency_contact_name' => 'Keluarga '.explode(' ', $name)[0],
            'emergency_contact_phone' => '081300001111',
            'emergency_contact_relation' => 'Orang tua',
        ]);

        return $user;
    }

    /**
     * @param  array{0: float, 1: float}  $point  titik asli di jalan yang benar-benar ada (OpenStreetMap/Nominatim, Nov 2026)
     * @param  list<string>  $photos
     * @param  list<array{0: string, 1: int, 2: int, 3: ?int, 4: array<int, list<string>>, 5: list<string>}>  $types
     */
    private function property(User $owner, string $name, string $gender, Area $area, array $point, string $street, string $village, string $district, array $photos, bool $exclusive, array $types, float $occupiedRatio = 0): Property
    {
        [$lat, $lng] = $point;
        // Nomor rumah fiktif hanya di alamat lengkap (privat); publik hanya melihat nama jalan.
        $houseNumber = mt_rand(2, 140);

        $property = Property::create([
            'owner_id' => $owner->id,
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'gender_type' => $gender,
            'is_exclusive' => $exclusive,
            'description' => "{$name} berada di lingkungan yang tenang dan aman, dekat dengan {$area->short_name}. Akses mudah ke transportasi umum, minimarket, dan tempat makan. Kamar dibersihkan secara rutin dan pemilik tinggal di dekat lokasi.",
            'rules' => "Jam bertamu sampai pukul 21.00.\nTamu lawan jenis tidak diperkenankan masuk kamar.\nDilarang membawa hewan peliharaan.\nJaga kebersihan dapur dan kamar mandi bersama.\nPembayaran sewa paling lambat pada tanggal jatuh tempo.",
            'address_line' => "{$street} No. {$houseNumber}, {$village}, {$district}, {$area->city}",
            'street_name' => $street,
            'village' => $village,
            'district' => $district,
            'city' => $area->city,
            'province' => $area->province,
            'lat' => $lat,
            'lng' => $lng,
            // Titik publik digeser 100–300 m (TRD 6.2).
            ...array_combine(['public_lat', 'public_lng'], GeoPrivacy::fuzz($lat, $lng)),
            'status' => PropertyStatus::Aktif,
            'verified_at' => now()->subMonths(4),
            'published_at' => now()->subMonths(4),
            'deposit_amount' => $exclusive ? 1000000 : 500000,
            'allowed_billing_cycles' => [1, 3, 6, 12],
        ]);

        foreach ($photos as $i => $photo) {
            $property->photos()->create([
                'path' => "/images/kos/{$photo}.jpg",
                'caption' => $i === 0 ? "Tampak depan {$name}" : "Suasana {$name}",
                'sort_order' => $i,
            ]);
        }

        $common = Facility::where('scope', 'umum')->inRandomOrder()->limit(mt_rand(4, 7))->pluck('id');
        $property->facilities()->sync(Facility::where('scope', 'umum')->where('name', 'WiFi')->pluck('id')->merge($common)->unique());

        foreach ($types as $order => [$typeName, $size, $price, $yearly, $floors, $facilityNames]) {
            $type = $property->roomTypes()->create([
                'name' => $typeName,
                'description' => "Kamar {$size} m² dengan pencahayaan alami.",
                'size_m2' => $size,
                'monthly_price' => $price,
                'yearly_price' => $yearly,
                'sort_order' => $order,
            ]);
            $type->facilities()->sync(Facility::where('scope', 'kamar')->whereIn('name', $facilityNames)->pluck('id'));

            foreach ($floors as $floor => $numbers) {
                foreach ($numbers as $number) {
                    $type->rooms()->create([
                        'property_id' => $property->id,
                        'number' => $number,
                        'floor' => $floor,
                        'status' => mt_rand(0, 100) / 100 < $occupiedRatio ? RoomStatus::Terisi : RoomStatus::Tersedia,
                    ]);
                }
            }
        }

        return $property;
    }

    private function tenancy(User $tenant, Room $room, CarbonImmutable $start, bool $currentPaid, int $overdueChance): Tenancy
    {
        $room->loadMissing('roomType', 'property');
        $rent = $room->price();

        $tenancy = Tenancy::create([
            'owner_id' => $room->property->owner_id,
            'property_id' => $room->property_id,
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'source' => 'manual',
            'start_date' => $start,
            'status' => $start->isFuture() ? TenancyStatus::AkanDatang : TenancyStatus::Aktif,
            'rent_amount' => $rent,
            'billing_cycle_months' => 1,
            'cycle_amount' => $rent,
            'billing_day' => min($start->day, 28),
            'next_period_start' => $start,
            'deposit_amount' => $room->property->deposit_amount,
            'deposit_status' => DepositStatus::Dibayar,
        ]);
        $room->update(['status' => RoomStatus::Terisi]);

        // Tagihan 6 bulan terakhir + periode berikutnya yang terbit 7 hari sebelumnya (PRD OWN-INV-01).
        $period = $start;
        $horizon = today()->addDays(7);
        $earliest = today()->subMonths(6)->startOfMonth();

        while ($period->lte($horizon)) {
            $periodEnd = BillingCalendar::nextStart($period, $tenancy->billing_day, 1)->subDay();
            if ($period->gte($earliest)) {
                $isLatest = BillingCalendar::nextStart($period, $tenancy->billing_day, 1)->gt($horizon);
                $isPast = $period->lt(today()->subDays(3));

                $invoice = $this->createInvoice->handle(InvoiceType::Sewa, $tenant, $room, [[
                    'kind' => 'sewa',
                    'description' => sprintf('Sewa Kamar %s, %s – %s', $room->number, $period->translatedFormat('j M Y'), $periodEnd->translatedFormat('j M Y')),
                    'unit_amount' => $rent,
                ]], $period, [
                    'tenancy_id' => $tenancy->id,
                    'period_start' => $period,
                    'period_end' => $periodEnd,
                    'issue_date' => $period->subDays(7),
                ]);
                $invoice->forceFill(['created_at' => $period->subDays(7)])->saveQuietly();

                $shouldPay = $isLatest ? $currentPaid && $period->lte(today()) : ($isPast && mt_rand(0, 100) >= ($period->gt(today()->subMonth()) ? $overdueChance : 0));

                if ($shouldPay) {
                    $paidAt = $period->subDays(mt_rand(0, 5))->setTime(mt_rand(8, 21), mt_rand(0, 59));
                    $manual = mt_rand(0, 100) < 12;
                    $invoice->payments()->create([
                        'owner_id' => $invoice->owner_id,
                        'channel' => $manual ? 'manual' : 'online',
                        'provider' => $manual ? null : 'simulasi',
                        'method' => $manual ? 'MANUAL' : ['QRIS', 'VA_BCA', 'VA_BRI', 'OVO', 'DANA'][mt_rand(0, 4)],
                        'amount' => $invoice->total_amount,
                        'status' => PaymentStatus::Berhasil,
                        'paid_at' => $paidAt,
                    ]);
                    $invoice->update([
                        'status' => InvoiceStatus::Lunas,
                        'paid_at' => $paidAt,
                        'paid_via' => $manual ? 'manual' : 'online',
                        'manual_payment_note' => $manual ? 'Dibayar tunai ke pemilik' : null,
                    ]);
                } elseif (! $isLatest && mt_rand(0, 100) < 30) {
                    $invoice->update(['status' => InvoiceStatus::Pending]);
                    $invoice->payments()->create([
                        'owner_id' => $invoice->owner_id, 'channel' => 'online', 'provider' => 'simulasi', 'method' => 'VA_BCA',
                        'amount' => $invoice->total_amount, 'status' => PaymentStatus::Pending, 'expires_at' => now()->addHours(10),
                    ]);
                }
            }
            $period = BillingCalendar::nextStart($period, $tenancy->billing_day, 1);
        }

        $tenancy->update(['next_period_start' => $period]);

        return $tenancy;
    }

    /** @param list<Property> $properties */
    private function expenses(User $owner, array $properties): void
    {
        for ($m = 6; $m >= 0; $m--) {
            $month = today()->subMonths($m)->startOfMonth();
            foreach ($properties as $property) {
                $rows = [
                    ['listrik', mt_rand(1800, 2600) * 1000, 'Tagihan listrik PLN'],
                    ['air', mt_rand(300, 520) * 1000, 'Tagihan PDAM'],
                    ['internet', 450000, 'Langganan internet 100 Mbps'],
                    ['kebersihan', 600000, 'Gaji petugas kebersihan'],
                ];
                if (mt_rand(0, 2) === 0) {
                    $rows[] = ['maintenance', mt_rand(3, 15) * 100000, ['Servis AC', 'Ganti kran kamar mandi', 'Perbaikan atap', 'Cat ulang lorong'][mt_rand(0, 3)]];
                }
                foreach ($rows as [$category, $amount, $description]) {
                    $day = min(mt_rand(1, 25), $m === 0 ? today()->day : 25);
                    Expense::create([
                        'owner_id' => $owner->id,
                        'property_id' => $property->id,
                        'category' => $category,
                        'amount' => $amount,
                        'spent_on' => $month->addDays($day - 1),
                        'description' => $description,
                        'created_by' => $owner->id,
                    ]);
                }
            }
        }
    }

    private function complaints(Tenancy $dimasTenancy, User $owner): void
    {
        $make = function (Tenancy $tenancy, string $category, string $title, string $description, ComplaintStatus $status, int $daysAgo, ?string $reply = null) use ($owner) {
            $complaint = Complaint::create([
                'number' => DocumentNumber::next('KLH', 'complaints'),
                'owner_id' => $tenancy->owner_id,
                'property_id' => $tenancy->property_id,
                'room_id' => $tenancy->room_id,
                'tenancy_id' => $tenancy->id,
                'tenant_id' => $tenancy->tenant_id,
                'category' => $category,
                'title' => $title,
                'description' => $description,
                'status' => $status,
                'created_at' => now()->subDays($daysAgo),
                'first_response_at' => $status !== ComplaintStatus::Menunggu ? now()->subDays($daysAgo)->addHours(5) : null,
                'resolved_at' => $status === ComplaintStatus::Selesai ? now()->subDays(max(0, $daysAgo - 2)) : null,
            ]);
            $complaint->updates()->create(['author_id' => $tenancy->tenant_id, 'to_status' => ComplaintStatus::Menunggu, 'message' => null, 'created_at' => now()->subDays($daysAgo)]);
            if ($status !== ComplaintStatus::Menunggu) {
                $complaint->updates()->create(['author_id' => $owner->id, 'from_status' => ComplaintStatus::Menunggu, 'to_status' => ComplaintStatus::Diproses, 'message' => $reply ?? 'Baik, teknisi akan datang besok pagi.', 'created_at' => now()->subDays($daysAgo)->addHours(5)]);
            }
            if ($status === ComplaintStatus::Selesai) {
                $complaint->updates()->create(['author_id' => $owner->id, 'from_status' => ComplaintStatus::Diproses, 'to_status' => ComplaintStatus::Selesai, 'message' => 'Sudah diperbaiki. Terima kasih atas laporannya.', 'created_at' => now()->subDays(max(0, $daysAgo - 2))]);
            }
        };

        $make($dimasTenancy, 'ac', 'AC bocor', 'AC meneteskan air ke lantai sejak kemarin malam, terutama saat dinyalakan lebih dari 1 jam.', ComplaintStatus::Diproses, 2, 'Terima kasih, teknisi AC dijadwalkan datang Jumat pukul 10.00.');
        $make($dimasTenancy, 'internet', 'WiFi sering terputus', 'Koneksi WiFi di lantai 2 sering putus setiap malam.', ComplaintStatus::Selesai, 40);

        $others = Tenancy::where('owner_id', $owner->id)->where('id', '!=', $dimasTenancy->id)->where('status', TenancyStatus::Aktif)->inRandomOrder()->limit(3)->get();
        $samples = [
            ['kamar_mandi', 'Kran wastafel rusak', 'Kran wastafel tidak bisa ditutup rapat sehingga air terus menetes.', ComplaintStatus::Menunggu, 1],
            ['listrik', 'Lampu kamar mati', 'Lampu utama kamar mati, sudah coba ganti bohlam tetapi tetap tidak menyala.', ComplaintStatus::Menunggu, 0],
            ['furnitur', 'Engsel lemari lepas', 'Pintu lemari sebelah kanan lepas dari engselnya.', ComplaintStatus::Selesai, 12],
        ];
        foreach ($others as $i => $tenancy) {
            [$category, $title, $description, $status, $days] = $samples[$i];
            $make($tenancy, $category, $title, $description, $status, $days);
        }
    }
}
