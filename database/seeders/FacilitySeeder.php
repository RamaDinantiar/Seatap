<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $facilities = [
            'kamar' => [
                ['AC', 'air-vent'], ['Kipas angin', 'fan'], ['Kamar mandi dalam', 'shower-head'], ['Water heater', 'heater'],
                ['Kasur', 'bed-double'], ['Lemari', 'archive'], ['Meja & kursi', 'armchair'], ['Jendela', 'app-window'], ['TV', 'tv'],
            ],
            'umum' => [
                ['WiFi', 'wifi'], ['Parkir motor', 'bike'], ['Parkir mobil', 'car'], ['Dapur bersama', 'cooking-pot'],
                ['Mesin cuci', 'washing-machine'], ['Ruang tamu', 'sofa'], ['CCTV', 'cctv'], ['Penjaga kos', 'shield-check'],
                ['Akses 24 jam', 'clock'], ['Laundry', 'shirt'],
            ],
        ];

        foreach ($facilities as $scope => $items) {
            foreach ($items as $order => [$name, $icon]) {
                Facility::updateOrCreate(['scope' => $scope, 'name' => $name], ['icon' => $icon, 'sort_order' => $order]);
            }
        }
    }
}
