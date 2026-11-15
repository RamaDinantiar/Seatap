<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;

class AreaSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            ['kampus', 'Universitas Indonesia, Depok', 'UI Depok', 'sekitar-ui-depok', 'Depok', 'Jawa Barat', -6.3606, 106.8272, ['UI', 'Kampus UI', 'UI Depok', 'Margonda'], 'area-24.jpg'],
            ['kampus', 'Institut Teknologi PLN, Jakarta', 'ITPLN JKT', 'sekitar-itpln-jakarta', 'Jakarta Barat', 'DKI Jakarta', -6.1714, 106.7210, ['ITPLN', 'Duri Kosambi', 'Cengkareng'], 'area-25.jpg'],
            ['perkantoran', 'BSD City, Tangerang Selatan', 'BSD', 'sekitar-bsd', 'Tangerang Selatan', 'Banten', -6.3019, 106.6527, ['BSD', 'BSD City', 'Serpong'], 'area-26.jpg'],
            ['area', 'Blok M, Jakarta Selatan', 'Blok M', 'sekitar-blok-m', 'Jakarta Selatan', 'DKI Jakarta', -6.2443, 106.8001, ['Blok M', 'Kebayoran Baru', 'Melawai'], 'area-27.jpg'],
            ['kampus', 'Telkom University, Bandung', 'Tel-U Bandung', 'sekitar-telkom-university', 'Kabupaten Bandung', 'Jawa Barat', -6.9733, 107.6303, ['Tel-U', 'Telkom University', 'Dayeuhkolot'], 'area-28.jpg'],
            ['kampus', 'Universitas Sultan Ageng Tirtayasa, Serang', 'UNTIRTA', 'sekitar-untirta', 'Serang', 'Banten', -6.1180, 106.1527, ['UNTIRTA', 'Serang'], 'area-29.jpg'],
            // Foto berikut dari Wikimedia Commons (CC BY / BY-SA) — atribusi di resources/js/lib/area-credits.ts.
            ['kampus', 'Institut Teknologi Bandung, Bandung', 'ITB Bandung', 'sekitar-itb-bandung', 'Kota Bandung', 'Jawa Barat', -6.8915, 107.6107, ['ITB', 'Ganesha', 'Dago', 'Tamansari'], 'area-itb.jpg'],
            ['kampus', 'Universitas Gadjah Mada, Yogyakarta', 'UGM Jogja', 'sekitar-ugm-yogyakarta', 'Sleman', 'DI Yogyakarta', -7.7713, 110.3775, ['UGM', 'Bulaksumur', 'Pogung', 'Karangmalang'], 'area-ugm.jpg'],
            ['perkantoran', 'Kuningan & Mega Kuningan, Jakarta Selatan', 'Kuningan', 'sekitar-kuningan', 'Jakarta Selatan', 'DKI Jakarta', -6.2297, 106.8262, ['Kuningan', 'Mega Kuningan', 'Rasuna Said', 'Setiabudi'], 'area-kuningan.jpg'],
            ['kampus', 'BINUS University Kemanggisan, Jakarta Barat', 'BINUS Anggrek', 'sekitar-binus-kemanggisan', 'Jakarta Barat', 'DKI Jakarta', -6.2018, 106.7826, ['BINUS', 'Binus Anggrek', 'Kemanggisan', 'Palmerah'], 'area-binus.jpg'],
            ['kampus', 'Universitas Padjadjaran Jatinangor, Sumedang', 'UNPAD Jatinangor', 'sekitar-unpad-jatinangor', 'Sumedang', 'Jawa Barat', -6.9264, 107.7742, ['UNPAD', 'Jatinangor', 'Sayang', 'Hegarmanah'], 'area-unpad.jpg'],
            ['kampus', 'UPN Veteran Jakarta, Pondok Labu', 'UPNVJ', 'sekitar-upn-veteran-jakarta', 'Jakarta Selatan', 'DKI Jakarta', -6.3155, 106.7948, ['UPNVJ', 'UPN Veteran', 'Pondok Labu', 'Cilandak'], 'area-upnvj.jpg'],
        ];

        foreach ($areas as $order => [$type, $name, $short, $slug, $city, $province, $lat, $lng, $aliases, $image]) {
            Area::updateOrCreate(['slug' => $slug], [
                'type' => $type,
                'name' => $name,
                'short_name' => $short,
                'city' => $city,
                'province' => $province,
                'lat' => $lat,
                'lng' => $lng,
                'aliases' => $aliases,
                'image_path' => '/images/area/'.$image,
                'is_featured' => true,
                'sort_order' => $order,
            ]);
        }

        // Kampus dan kawasan tambahan: ikut muncul di saran pencarian, tidak di carousel beranda (belum punya foto).
        // Koordinat adalah titik pusat perkiraan; verifikasi di peta sebelum dipakai untuk wilayah baru.
        $more = [
            ['kampus', 'IPB University Dramaga, Bogor', 'IPB Dramaga', 'sekitar-ipb-bogor', 'Kabupaten Bogor', 'Jawa Barat', -6.5586, 106.7270, ['IPB', 'Dramaga', 'Darmaga']],
            ['kampus', 'Universitas Diponegoro Tembalang, Semarang', 'UNDIP Tembalang', 'sekitar-undip-semarang', 'Semarang', 'Jawa Tengah', -7.0511, 110.4380, ['UNDIP', 'Tembalang']],
            ['kampus', 'Institut Teknologi Sepuluh Nopember, Surabaya', 'ITS Surabaya', 'sekitar-its-surabaya', 'Surabaya', 'Jawa Timur', -7.2819, 112.7949, ['ITS', 'Sukolilo', 'Keputih']],
            ['kampus', 'Universitas Airlangga Mulyorejo, Surabaya', 'UNAIR Mulyorejo', 'sekitar-unair-surabaya', 'Surabaya', 'Jawa Timur', -7.2681, 112.7861, ['UNAIR', 'Mulyorejo']],
            ['kampus', 'Universitas Brawijaya, Malang', 'UB Malang', 'sekitar-ub-malang', 'Malang', 'Jawa Timur', -7.9522, 112.6141, ['UB', 'Brawijaya']],
            ['kampus', 'Universitas Sebelas Maret, Surakarta', 'UNS Solo', 'sekitar-uns-surakarta', 'Surakarta', 'Jawa Tengah', -7.5599, 110.8560, ['UNS', 'Kentingan', 'Solo']],
            ['kampus', 'Universitas Hasanuddin Tamalanrea, Makassar', 'UNHAS Makassar', 'sekitar-unhas-makassar', 'Makassar', 'Sulawesi Selatan', -5.1330, 119.4875, ['UNHAS', 'Tamalanrea']],
            ['kampus', 'Universitas Sumatera Utara, Medan', 'USU Medan', 'sekitar-usu-medan', 'Medan', 'Sumatera Utara', 3.5603, 98.6568, ['USU', 'Padang Bulan']],
            ['kampus', 'Universitas Negeri Jakarta, Rawamangun', 'UNJ Rawamangun', 'sekitar-unj-rawamangun', 'Jakarta Timur', 'DKI Jakarta', -6.1950, 106.8814, ['UNJ', 'Rawamangun']],
            ['kampus', 'Universitas Trisakti, Grogol', 'Trisakti Grogol', 'sekitar-trisakti-grogol', 'Jakarta Barat', 'DKI Jakarta', -6.1685, 106.7918, ['Trisakti', 'Grogol']],
            ['kampus', 'Universitas Pelita Harapan, Karawaci', 'UPH Karawaci', 'sekitar-uph-karawaci', 'Tangerang', 'Banten', -6.2292, 106.6087, ['UPH', 'Karawaci', 'Lippo Karawaci']],
            ['kampus', 'Universitas Multimedia Nusantara, Gading Serpong', 'UMN Serpong', 'sekitar-umn-gading-serpong', 'Tangerang', 'Banten', -6.2565, 106.6180, ['UMN', 'Gading Serpong', 'Scientia']],
            ['perkantoran', 'SCBD & Sudirman, Jakarta Selatan', 'SCBD', 'sekitar-scbd-sudirman', 'Jakarta Selatan', 'DKI Jakarta', -6.2253, 106.8095, ['SCBD', 'Sudirman']],
            ['perkantoran', 'Thamrin & Bundaran HI, Jakarta Pusat', 'Thamrin', 'sekitar-thamrin', 'Jakarta Pusat', 'DKI Jakarta', -6.1950, 106.8230, ['Thamrin', 'Bundaran HI', 'Menteng']],
            ['perkantoran', 'Kelapa Gading, Jakarta Utara', 'Kelapa Gading', 'sekitar-kelapa-gading', 'Jakarta Utara', 'DKI Jakarta', -6.1580, 106.9060, ['Kelapa Gading']],
            ['perkantoran', 'Alam Sutera, Tangerang', 'Alam Sutera', 'sekitar-alam-sutera', 'Tangerang', 'Banten', -6.2230, 106.6510, ['Alam Sutera']],
            ['area', 'Kemang, Jakarta Selatan', 'Kemang', 'sekitar-kemang-jakarta', 'Jakarta Selatan', 'DKI Jakarta', -6.2720, 106.8140, ['Kemang', 'Kemang Raya']],
            ['area', 'Pondok Indah, Jakarta Selatan', 'Pondok Indah', 'sekitar-pondok-indah', 'Jakarta Selatan', 'DKI Jakarta', -6.2756, 106.7828, ['Pondok Indah', 'PIM']],
            ['area', 'Tebet, Jakarta Selatan', 'Tebet', 'sekitar-tebet', 'Jakarta Selatan', 'DKI Jakarta', -6.2260, 106.8580, ['Tebet', 'Stasiun Tebet']],
        ];

        foreach ($more as $order => [$type, $name, $short, $slug, $city, $province, $lat, $lng, $aliases]) {
            Area::updateOrCreate(['slug' => $slug], [
                'type' => $type, 'name' => $name, 'short_name' => $short, 'city' => $city, 'province' => $province,
                'lat' => $lat, 'lng' => $lng, 'aliases' => $aliases, 'is_featured' => false, 'sort_order' => 100 + $order,
            ]);
        }
    }
}
