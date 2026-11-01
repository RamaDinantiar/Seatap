<?php

namespace Tests\Feature;

use App\Actions\Tenancy\ImportTenants;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\Invitation;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use App\Support\Spreadsheet;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

/** Ekspor Excel (PRD OWN-REP-01 KP3) dan impor penghuni dari Excel/CSV (PRD OWN-TEN-01 KP4). */
class ExportImportTest extends TestCase
{
    use RefreshDatabase;

    private User $sri;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-10 09:00:00');
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        $this->sri = User::where('email', 'sri@seatap.test')->firstOrFail();
    }

    /** @return array<string, list<list<mixed>>> nama sheet → baris (termasuk judul) */
    private function sheets(TestResponse $response): array
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $response->streamedContent());
        $reader = new Reader;
        $reader->open($path);
        $out = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $out[$sheet->getName()][] = $row->toArray();
            }
        }
        $reader->close();
        unlink($path);

        return $out;
    }

    /** @return list<Room> */
    private function availableRooms(int $count): array
    {
        return Room::with('property')->whereHas('property', fn ($q) => $q->where('owner_id', $this->sri->id))
            ->where('status', RoomStatus::Tersedia)->take($count)->get()->all();
    }

    public function test_report_export_has_summary_and_detail_sheets(): void
    {
        $response = $this->actingAs($this->sri)->get('/pemilik/laporan/ekspor?bulan=2026-11')->assertOk();
        $this->assertStringContainsString('laporan-seatap-2026-11.xlsx', (string) $response->headers->get('content-disposition'));

        $sheets = $this->sheets($response);
        $this->assertSame(['Ringkasan', 'Pemasukan', 'Pengeluaran', 'Okupansi', 'Tagihan'], array_keys($sheets));
        $this->assertSame(['Bulan', 'November 2026'], $sheets['Ringkasan'][1]);
        $this->assertIsInt($sheets['Ringkasan'][3][1], 'Nominal ditulis sebagai angka agar bisa dijumlahkan di Excel.');
    }

    public function test_invoice_export_follows_filters_and_only_shows_own_data(): void
    {
        $sheets = $this->sheets($this->actingAs($this->sri)->get('/pemilik/tagihan/ekspor?status=lunas')->assertOk());
        $rows = array_slice($sheets['Tagihan'], 1);

        $this->assertNotEmpty($rows);
        $this->assertSame([InvoiceStatus::Lunas->label()], array_values(array_unique(array_column($rows, 8))));

        $mine = Property::where('owner_id', $this->sri->id)->pluck('name')->all();
        $this->assertEmpty(array_diff(array_unique(array_column($rows, 1)), $mine));
    }

    public function test_tenant_export_lists_active_tenants_without_emergency_contacts(): void
    {
        $sheets = $this->sheets($this->actingAs($this->sri)->get('/pemilik/penghuni/ekspor')->assertOk());

        $this->assertSame(Tenancy::where('owner_id', $this->sri->id)->where('status', 'aktif')->count(), count($sheets['Penghuni']) - 1);
        $this->assertNotContains('Kontak darurat', $sheets['Penghuni'][0]);
        $this->assertMatchesRegularExpression('/^08\d+$/', (string) $sheets['Penghuni'][1][1]);
    }

    public function test_template_lists_available_rooms(): void
    {
        $sheets = $this->sheets($this->actingAs($this->sri)->get('/pemilik/penghuni/impor/template')->assertOk());

        $this->assertSame(array_values(ImportTenants::COLUMNS), $sheets['Penghuni'][0]);
        $this->assertCount(1, $sheets['Penghuni'], 'Sheet isian kosong (tanpa baris contoh yang bisa ikut terimpor).');
        $this->assertSame(Room::whereHas('property', fn ($q) => $q->where('owner_id', $this->sri->id))->where('status', RoomStatus::Tersedia)->count(), count($sheets['Kamar tersedia']) - 1);
    }

    public function test_xlsx_import_previews_then_saves_only_valid_rows(): void
    {
        [$a, $b] = $this->availableRooms(2);
        $occupied = Room::with('property')->whereHas('property', fn ($q) => $q->where('owner_id', $this->sri->id))->where('status', RoomStatus::Terisi)->firstOrFail();

        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        Spreadsheet::save($path, ['Penghuni' => ['headers' => array_values(ImportTenants::COLUMNS), 'rows' => [
            ['Andi Impor', '0812 9000 0001', 'andi@impor.test', $a->property->name, $a->number, new \DateTimeImmutable('2025-08-15'), null, 1_250_000, 1, 500_000, 'ya'],
            ['Bela Impor', '81290000002', null, $b->property->name, $b->number, '01/10/2026', null, null, 3, null, 'tidak'],
            ['Nomor Salah', '12345', null, $a->property->name, $a->number, '01/10/2026', null, 1_000_000, 1, 0, ''],
            ['Kamar Terisi', '081290000004', null, $occupied->property->name, $occupied->number, '01/10/2026', null, 1_000_000, 1, 0, ''],
            ['Kamar Dobel', '081290000005', null, $a->property->name, $a->number, '01/10/2026', null, 1_000_000, 1, 0, ''],
        ]]]);

        $location = $this->actingAs($this->sri)->post('/pemilik/penghuni/impor', ['file' => new UploadedFile($path, 'penghuni.xlsx', null, null, true)])
            ->assertSessionHasNoErrors()->assertRedirectContains('pratinjau=')->headers->get('Location');
        parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $q);

        $this->get($location)->assertInertia(fn ($page) => $page->component('owner/tenants/import')
            ->where('rows.0.ok', true)->where('rows.0.first_period', '2026-11-15')
            ->where('rows.1.ok', true)->where('rows.1.rent_amount', $b->roomType->monthly_price)
            ->where('rows.2.ok', false)->where('rows.3.ok', false)->where('rows.4.ok', false)
            ->where('rows.4.errors.0', "Kamar {$a->number} sudah dipakai di baris 2."));

        $this->assertSame(0, Tenancy::where('owner_id', $this->sri->id)->whereHas('tenant', fn ($t) => $t->where('name', 'like', '%Impor'))->count(), 'Pratinjau tidak menyimpan apa pun.');

        // Pemilik lain tidak bisa memakai token pratinjau milik Sri.
        $other = User::where('account_type', 'pemilik')->whereKeyNot($this->sri->id)->firstOrFail();
        $this->actingAs($other)->post('/pemilik/penghuni/impor/simpan', ['token' => $q['pratinjau']])->assertSessionHas('toast.type', 'error');

        $this->actingAs($this->sri)->post('/pemilik/penghuni/impor/simpan', ['token' => $q['pratinjau']])->assertSessionHas('import_result.imported', 2);

        $andi = Tenancy::with('tenant')->where('room_id', $a->id)->where('status', 'aktif')->firstOrFail();
        $this->assertSame('+6281290000001', $andi->tenant->phone);
        $this->assertSame('2025-08-15', $andi->start_date->toDateString());
        $this->assertSame(1_250_000, $andi->rent_amount);
        $this->assertSame(RoomStatus::Terisi, $a->fresh()->status);
        $this->assertTrue(Invitation::where('tenancy_id', $andi->id)->exists());

        $bela = Tenancy::where('room_id', $b->id)->whereIn('status', ['aktif', 'akan_datang'])->firstOrFail();
        $this->assertSame(3, $bela->billing_cycle_months);
        $this->assertSame(0, $bela->deposit_amount);

        // Token sekali pakai.
        $this->post('/pemilik/penghuni/impor/simpan', ['token' => $q['pratinjau']])->assertSessionHas('toast.type', 'error');
    }

    public function test_semicolon_csv_from_indonesian_excel_is_accepted(): void
    {
        [$room] = $this->availableRooms(1);
        $csv = "\u{FEFF}".implode(';', ImportTenants::COLUMNS)."\n"
            ."Citra CSV;081290000009;;{$room->property->name};{$room->number};05/09/2026;;Rp 1.400.000;1;;\n";
        $path = tempnam(sys_get_temp_dir(), 'imp');
        file_put_contents($path, $csv);

        $location = $this->actingAs($this->sri)->post('/pemilik/penghuni/impor', ['file' => new UploadedFile($path, 'penghuni.csv', 'text/csv', null, true)])
            ->assertSessionHasNoErrors()->headers->get('Location');

        $this->get($location)->assertInertia(fn ($page) => $page->where('rows.0.ok', true)->where('rows.0.rent_amount', 1_400_000)->where('rows.0.start_date', '2026-09-05'));
    }

    public function test_wrong_file_is_rejected_with_a_clear_message(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'imp');
        file_put_contents($path, "foo,bar\n1,2\n");

        $this->actingAs($this->sri)->post('/pemilik/penghuni/impor', ['file' => new UploadedFile($path, 'lain.csv', 'text/csv', null, true)])
            ->assertSessionHasErrors(['file' => 'Judul kolom tidak dikenali. Gunakan template dari Seatap tanpa mengubah baris judul.']);
    }
}
