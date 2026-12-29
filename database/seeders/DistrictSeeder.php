<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $kulonProgo = City::where('code', '34.01')->firstOrFail();
        $bantul = City::where('code', '34.02')->firstOrFail();
        $gunungkidul = City::where('code', '34.03')->firstOrFail();
        $sleman = City::where('code', '34.04')->firstOrFail();
        $yogyakarta = City::where('code', '34.71')->firstOrFail();

        District::create([
            'city_id' => $kulonProgo->id,
            'code' => '34.01.01',
            'name' => 'Temon',
        ]);
        District::create([
            'city_id' => $kulonProgo->id,
            'code' => '34.01.02',
            'name' => 'Wates',
        ]);
        District::create([
            'city_id' => $bantul->id,
            'code' => '34.02.01',
            'name' => 'Srandakan',
        ]);
        District::create([
            'city_id' => $bantul->id,
            'code' => '34.02.02',
            'name' => 'Sanden',
        ]);
        District::create([
            'city_id' => $gunungkidul->id,
            'code' => '34.03.01',
            'name' => 'Wonosari',
        ]);
        District::create([
            'city_id' => $gunungkidul->id,
            'code' => '34.03.02',
            'name' => 'Nglipar',
        ]);
        District::create([
            'city_id' => $sleman->id,
            'code' => '34.04.01',
            'name' => 'Gamping',
        ]);
        District::create([
            'city_id' => $sleman->id,
            'code' => '34.04.07',
            'name' => 'Depok',
        ]);
        District::create([
            'city_id' => $yogyakarta->id,
            'code' => '34.71.01',
            'name' => 'Tegalrejo',
        ]);
        District::create([
            'city_id' => $yogyakarta->id,
            'code' => '34.71.03',
            'name' => 'Gondokusuman',
        ]);
    }
}
