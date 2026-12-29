<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Province;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $province = Province::where('code', 'DIY')->firstOrFail();

        City::create([
            'province_id' => $province->id,
            'code' => '34.01',
            'name' => 'Kabupaten Kulon Progo',
        ]);
        City::create([
            'province_id' => $province->id,
            'code' => '34.02',
            'name' => 'Kabupaten Bantul',
        ]);
        City::create([
            'province_id' => $province->id,
            'code' => '34.03',
            'name' => 'Kabupaten Gunungkidul',
        ]);
        City::create([
            'province_id' => $province->id,
            'code' => '34.04',
            'name' => 'Kabupaten Sleman',
        ]);
        City::create([
            'province_id' => $province->id,
            'code' => '34.71',
            'name' => 'Kota Yogyakarta',
        ]);
    }
}
