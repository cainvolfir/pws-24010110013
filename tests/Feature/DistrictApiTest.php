<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistrictApiTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    private User $admin;

    private User $operator;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->user = User::factory()->create(['role' => 'user']);

        $province = Province::create(['code' => 'DIY', 'name' => 'DI Yogyakarta']);
        $this->city = City::create([
            'province_id' => $province->id,
            'code' => '34.01',
            'name' => 'Kabupaten Kulon Progo',
        ]);
    }

    private function makeDistrict(string $code = '34.01.01', string $name = 'Temon'): District
    {
        return District::create([
            'city_id' => $this->city->id,
            'code' => $code,
            'name' => $name,
        ]);
    }

    public function test_tanpa_token_endpoint_district_ditolak_401(): void
    {
        $district = $this->makeDistrict();

        $requests = [
            ['GET', '/api/districts', []],
            ['GET', "/api/cities/{$this->city->id}/districts", []],
            ['POST', '/api/districts', ['city_id' => $this->city->id, 'code' => '34.01.90', 'name' => 'Kecamatan Baru']],
            ['GET', "/api/districts/{$district->id}", []],
            ['PUT', "/api/districts/{$district->id}", ['city_id' => $this->city->id, 'code' => '34.01.01', 'name' => 'Kecamatan Baru']],
            ['PATCH', "/api/districts/{$district->id}", ['name' => 'Kecamatan Baru']],
            ['DELETE', "/api/districts/{$district->id}", []],
        ];

        foreach ($requests as [$method, $uri, $payload]) {
            $this->json($method, $uri, $payload)
                ->assertStatus(401)
                ->assertExactJson(['message' => 'Unauthenticated.']);
        }
    }

    public function test_user_bisa_melihat_daftar_district_dan_district_per_city(): void
    {
        $this->makeDistrict('34.01.01', 'Temon');
        $this->makeDistrict('34.01.02', 'Wates');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/districts')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', '34.01.01')
            ->assertJsonPath('meta.per_page', 10);

        $this->actingAs($this->user, 'api')
            ->getJson("/api/cities/{$this->city->id}/districts")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.code', '34.01.02');
    }

    public function test_detail_district_dan_district_yang_tidak_ada_404(): void
    {
        $district = $this->makeDistrict();

        $this->actingAs($this->user, 'api')
            ->getJson("/api/districts/{$district->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.code', '34.01.01')
            ->assertJsonPath('data.city.code', '34.01');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/districts/999999')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Data not found.']);
    }

    public function test_user_biasa_tidak_boleh_menulis_district(): void
    {
        $district = $this->makeDistrict();

        $forbidden = fn ($response) => $response
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);

        $forbidden($this->actingAs($this->user, 'api')->postJson('/api/districts', [
            'city_id' => $this->city->id,
            'code' => '34.01.90',
            'name' => 'Kecamatan Terlarang',
        ]));
        $forbidden($this->actingAs($this->user, 'api')->putJson("/api/districts/{$district->id}", [
            'city_id' => $this->city->id,
            'code' => '34.01.01',
            'name' => 'Ubah Terlarang',
        ]));
        $forbidden($this->actingAs($this->user, 'api')->patchJson("/api/districts/{$district->id}", ['name' => 'Patch Terlarang']));
        $forbidden($this->actingAs($this->user, 'api')->deleteJson("/api/districts/{$district->id}"));

        $this->assertDatabaseMissing('districts', ['code' => '34.01.90']);
        $this->assertDatabaseHas('districts', ['id' => $district->id, 'name' => 'Temon', 'deleted_at' => null]);
    }

    public function test_operator_dan_admin_bisa_menambah_mengubah_dan_menghapus_district(): void
    {
        foreach ([$this->operator, $this->admin] as $actor) {
            $code = '34.01.9'.$actor->id;

            $created = $this->actingAs($actor, 'api')->postJson('/api/districts', [
                'city_id' => $this->city->id,
                'code' => $code,
                'name' => 'Kecamatan '.$actor->role,
            ])
                ->assertStatus(201)
                ->assertJsonPath('data.code', $code);

            $id = $created->json('data.id');

            $this->actingAs($actor, 'api')->putJson("/api/districts/{$id}", [
                'city_id' => $this->city->id,
                'code' => $code,
                'name' => 'Kecamatan PUT '.$actor->role,
            ])
                ->assertStatus(200)
                ->assertJsonPath('data.name', 'Kecamatan PUT '.$actor->role);

            $this->actingAs($actor, 'api')->patchJson("/api/districts/{$id}", ['name' => 'Kecamatan PATCH '.$actor->role])
                ->assertStatus(200)
                ->assertJsonPath('data.name', 'Kecamatan PATCH '.$actor->role);

            $this->actingAs($actor, 'api')->deleteJson("/api/districts/{$id}")->assertStatus(204);
            $this->assertSoftDeleted('districts', ['id' => $id]);
        }
    }

    public function test_validasi_district_gagal_dibalas_422(): void
    {
        $this->makeDistrict();

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/districts', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['city_id', 'code', 'name']);

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/districts', [
                'city_id' => $this->city->id,
                'code' => '34.01.01',
                'name' => 'Duplikat',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    }
}
