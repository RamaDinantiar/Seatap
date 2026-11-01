<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Okupansi bulanan di laporan pemilik (PRD OWN-REP-01: rata-rata % bulan itu + kamar terisi di akhir bulan). */
class OccupancyReportTest extends TestCase
{
    use RefreshDatabase;

    private User $sri;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-10 09:00:00');
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        $this->sri = User::where('email', 'sri@seatap.test')->firstOrFail();
        $this->property = Property::where('owner_id', $this->sri->id)->orderBy('name')->firstOrFail();
    }

    /** Mulai dari tabel snapshot kosong (seeder demo mengisi riwayat 120 hari). */
    private function withoutSeededHistory(): void
    {
        DB::table('occupancy_snapshots')->delete();
    }

    private function snapshot(string $date, int $total, int $occupied, int $maintenance = 0): void
    {
        DB::table('occupancy_snapshots')->insert([
            'property_id' => $this->property->id, 'snapshot_date' => $date, 'total_rooms' => $total,
            'available_rooms' => $total - $occupied - $maintenance, 'reserved_rooms' => 0, 'occupied_rooms' => $occupied, 'maintenance_rooms' => $maintenance,
        ]);
    }

    public function test_past_month_averages_daily_snapshots_and_excludes_maintenance_rooms(): void
    {
        $this->withoutSeededHistory();
        $this->snapshot('2026-10-01', 10, 5);       // 50%
        $this->snapshot('2026-10-02', 10, 8, 2);    // 8/8 = 100%
        $this->snapshot('2026-10-31', 10, 7);       // 70%
        $this->snapshot('2026-09-15', 10, 4);       // bulan lalu: 40%

        $this->actingAs($this->sri)->get("/pemilik/laporan?bulan=2026-10&properti={$this->property->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('summary.occupancy', 73)
                ->where('summary.prev_occupancy', 40)
                ->where('summary.occupied_rooms', 7)
                ->where('summary.total_rooms', 10)
                ->where('summary.occupancy_as_of', '2026-10-31')
                ->has('occupancyDays', 3)
                ->where('occupancyDays.1', ['date' => '2026-10-02', 'occupied' => 8, 'rentable' => 8, 'pct' => 100]));
    }

    public function test_current_month_adds_todays_live_count(): void
    {
        $this->withoutSeededHistory();
        $this->snapshot('2026-11-09', 10, 5);
        $rooms = $this->property->rooms()->get();

        $this->actingAs($this->sri)->get("/pemilik/laporan?properti={$this->property->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('occupancyDays', 2)
                ->where('occupancyDays.1.date', '2026-11-10')
                ->where('summary.total_rooms', $rooms->count())
                ->where('summary.occupied_rooms', $rooms->where('status.value', 'terisi')->count()));
    }

    public function test_month_without_data_shows_no_average(): void
    {
        $this->withoutSeededHistory();
        $this->actingAs($this->sri)->get('/pemilik/laporan?bulan=2025-01')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('summary.occupancy', null)->has('occupancyDays', 0));
    }

    public function test_demo_seeder_backfills_history_for_the_chart(): void
    {
        $this->assertSame(120, DB::table('occupancy_snapshots')->where('property_id', $this->property->id)->count());
    }
}
