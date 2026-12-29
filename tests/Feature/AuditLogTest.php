<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Database\Seeders\CitySeeder;
use Database\Seeders\DistrictSeeder;
use Database\Seeders\ProvinceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->user = User::factory()->create(['role' => 'user']);
    }

    private function makeProvince(): Province
    {
        return Province::create(['code' => 'DIY', 'name' => 'DI Yogyakarta']);
    }

    private function makeCity(Province $province): City
    {
        return City::create([
            'province_id' => $province->id,
            'code' => '34.01',
            'name' => 'Kabupaten Kulon Progo',
        ]);
    }

    private function makeDistrict(City $city): District
    {
        return District::create([
            'city_id' => $city->id,
            'code' => '34.01.01',
            'name' => 'Temon',
        ]);
    }

    private function decode(string $line): array
    {
        return json_decode($line, true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_created_mencatat_message_user_id_dan_changes_tanpa_kolom_teknis(): void
    {
        $path = $this->captureLog('audit');

        $province = $this->actingAs($this->admin, 'api')
            ->postJson('/api/provinces', ['code' => 'DIY', 'name' => 'DI Yogyakarta'])
            ->assertStatus(201)
            ->json('data');

        $city = $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities', ['province_id' => $province['id'], 'code' => '34.01', 'name' => 'Kabupaten Kulon Progo'])
            ->assertStatus(201)
            ->json('data');

        $district = $this->actingAs($this->admin, 'api')
            ->postJson('/api/districts', ['city_id' => $city['id'], 'code' => '34.01.01', 'name' => 'Temon'])
            ->assertStatus(201)
            ->json('data');

        $lines = array_map(fn ($line) => $this->decode($line), $this->logLines($path));

        $this->assertCount(3, $lines);

        $expected = [
            ['province.created', $province['id'], ['code' => ['old' => null, 'new' => 'DIY'], 'name' => ['old' => null, 'new' => 'DI Yogyakarta']]],
            ['city.created', $city['id'], ['province_id' => ['old' => null, 'new' => $province['id']], 'code' => ['old' => null, 'new' => '34.01'], 'name' => ['old' => null, 'new' => 'Kabupaten Kulon Progo']]],
            ['district.created', $district['id'], ['city_id' => ['old' => null, 'new' => $city['id']], 'code' => ['old' => null, 'new' => '34.01.01'], 'name' => ['old' => null, 'new' => 'Temon']]],
        ];

        foreach ($expected as $index => [$message, $id, $changes]) {
            $log = $lines[$index];

            $this->assertSame($message, $log['message']);
            $this->assertSame($this->admin->id, $log['context']['user_id']);
            $this->assertSame($id, $log['context']['id']);
            $this->assertSame($changes, $log['context']['changes']);

            foreach (['id', 'created_at', 'updated_at', 'deleted_at'] as $kolom) {
                $this->assertArrayNotHasKey($kolom, $log['context']['changes']);
            }
        }
    }

    public function test_updated_hanya_mencatat_kolom_yang_berubah(): void
    {
        $province = $this->makeProvince();
        $city = $this->makeCity($province);
        $district = $this->makeDistrict($city);

        $path = $this->captureLog('audit');

        $this->actingAs($this->admin, 'api')
            ->patchJson("/api/provinces/{$province->id}", ['name' => 'DI Yogyakarta Baru'])
            ->assertStatus(200);

        $this->actingAs($this->admin, 'api')
            ->patchJson("/api/cities/{$city->id}", ['name' => 'Kulon Progo Baru'])
            ->assertStatus(200);

        $this->actingAs($this->admin, 'api')
            ->patchJson("/api/districts/{$district->id}", ['name' => 'Temon Baru'])
            ->assertStatus(200);

        $lines = array_map(fn ($line) => $this->decode($line), $this->logLines($path));

        $this->assertCount(3, $lines);

        $this->assertSame('province.updated', $lines[0]['message']);
        $this->assertSame($this->admin->id, $lines[0]['context']['user_id']);
        $this->assertSame($province->id, $lines[0]['context']['id']);
        $this->assertSame(['name' => ['old' => 'DI Yogyakarta', 'new' => 'DI Yogyakarta Baru']], $lines[0]['context']['changes']);

        $this->assertSame('city.updated', $lines[1]['message']);
        $this->assertSame(['name' => ['old' => 'Kabupaten Kulon Progo', 'new' => 'Kulon Progo Baru']], $lines[1]['context']['changes']);

        $this->assertSame('district.updated', $lines[2]['message']);
        $this->assertSame(['name' => ['old' => 'Temon', 'new' => 'Temon Baru']], $lines[2]['context']['changes']);
    }

    public function test_deleted_mencatat_new_null_tanpa_kolom_teknis(): void
    {
        $province = $this->makeProvince();
        $city = $this->makeCity($province);
        $district = $this->makeDistrict($city);

        $path = $this->captureLog('audit');

        $this->actingAs($this->admin, 'api')->deleteJson("/api/districts/{$district->id}")->assertStatus(204);
        $this->actingAs($this->admin, 'api')->deleteJson("/api/cities/{$city->id}")->assertStatus(204);
        $this->actingAs($this->admin, 'api')->deleteJson("/api/provinces/{$province->id}")->assertStatus(204);

        $lines = array_map(fn ($line) => $this->decode($line), $this->logLines($path));

        $this->assertCount(3, $lines);

        $this->assertSame('district.deleted', $lines[0]['message']);
        $this->assertSame([
            'city_id' => ['old' => $city->id, 'new' => null],
            'code' => ['old' => '34.01.01', 'new' => null],
            'name' => ['old' => 'Temon', 'new' => null],
        ], $lines[0]['context']['changes']);

        $this->assertSame('city.deleted', $lines[1]['message']);
        $this->assertSame('province.deleted', $lines[2]['message']);
        $this->assertSame(['code' => ['old' => 'DIY', 'new' => null], 'name' => ['old' => 'DI Yogyakarta', 'new' => null]], $lines[2]['context']['changes']);

        foreach ($lines as $log) {
            $this->assertArrayNotHasKey('deleted_at', $log['context']['changes']);
            $this->assertArrayNotHasKey('id', $log['context']['changes']);
        }
    }

    public function test_restore_mencatat_tepat_satu_baris_tanpa_baris_updated(): void
    {
        $province = $this->makeProvince();
        $city = $this->makeCity($province);
        $district = $this->makeDistrict($city);

        $district->delete();
        $city->delete();

        $path = $this->captureLog('audit');

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$city->id}/restore")
            ->assertStatus(200);

        $lines = array_map(fn ($line) => $this->decode($line), $this->logLines($path));

        $this->assertCount(1, $lines);
        $this->assertSame('city.restored', $lines[0]['message']);
        $this->assertSame($this->admin->id, $lines[0]['context']['user_id']);
        $this->assertSame($city->id, $lines[0]['context']['id']);
        $this->assertSame([
            'province_id' => ['old' => null, 'new' => $province->id],
            'code' => ['old' => null, 'new' => '34.01'],
            'name' => ['old' => null, 'new' => 'Kabupaten Kulon Progo'],
        ], $lines[0]['context']['changes']);

        $path = $this->captureLog('audit');

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$district->id}/restore")
            ->assertStatus(200);

        $lines = array_map(fn ($line) => $this->decode($line), $this->logLines($path));

        $this->assertCount(1, $lines);
        $this->assertSame('district.restored', $lines[0]['message']);
        $this->assertSame([
            'city_id' => ['old' => null, 'new' => $city->id],
            'code' => ['old' => null, 'new' => '34.01.01'],
            'name' => ['old' => null, 'new' => 'Temon'],
        ], $lines[0]['context']['changes']);
    }

    public function test_request_ditolak_tidak_menulis_audit_log(): void
    {
        $province = $this->makeProvince();
        $city = $this->makeCity($province);

        $path = $this->captureLog('audit');

        $this->actingAs($this->user, 'api')
            ->postJson('/api/provinces', ['code' => 'NTB', 'name' => 'Nusa Tenggara Barat'])
            ->assertStatus(403);

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/provinces/{$province->id}")
            ->assertStatus(409);

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities', ['province_id' => $province->id, 'code' => $city->code, 'name' => 'Duplikat'])
            ->assertStatus(422);

        $this->assertSame([], $this->logLines($path));
    }

    public function test_seeder_tidak_menulis_audit_log(): void
    {
        $path = $this->captureLog('audit');

        $this->seed(ProvinceSeeder::class);
        $this->seed(CitySeeder::class);
        $this->seed(DistrictSeeder::class);

        $this->assertSame([], $this->logLines($path));
        $this->assertDatabaseHas('provinces', ['code' => 'DIY']);
        $this->assertDatabaseHas('cities', ['code' => '34.01']);
        $this->assertDatabaseHas('districts', ['code' => '34.01.01']);
    }

    public function test_request_id_ada_di_baris_audit_dan_sama_dengan_header(): void
    {
        $path = $this->captureLog('audit');

        $response = $this->actingAs($this->admin, 'api')
            ->postJson('/api/provinces', ['code' => 'DIY', 'name' => 'DI Yogyakarta'])
            ->assertStatus(201);

        $requestId = $response->headers->get('X-Request-Id');
        $this->assertNotEmpty($requestId);

        $lines = $this->logLines($path);
        $this->assertCount(1, $lines);

        $log = $this->decode($lines[0]);
        $this->assertSame('province.created', $log['message']);
        $this->assertSame($requestId, $log['extra']['request_id']);
    }
}
