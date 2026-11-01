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
    }
}
