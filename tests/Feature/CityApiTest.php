<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityApiTest extends TestCase
{
    use RefreshDatabase;

    private Province $province;

    private User $admin;

    private User $operator;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->user = User::factory()->create(['role' => 'user']);
        $this->province = Province::create(['code' => 'DIY', 'name' => 'DI Yogyakarta']);
    }

    private function makeCity(string $code = '34.01', string $name = 'Kabupaten Kulon Progo'): City
    {
        return City::create([
            'province_id' => $this->province->id,
            'code' => $code,
            'name' => $name,
        ]);
    }

    public function test_tanpa_token_endpoint_city_ditolak_401(): void
    {
        $city = $this->makeCity();

        $requests = [
            ['GET', '/api/cities', []],
            ['GET', "/api/provinces/{$this->province->id}/cities", []],
            ['POST', '/api/cities', ['province_id' => $this->province->id, 'code' => '34.99', 'name' => 'Kota Baru']],
            ['GET', "/api/cities/{$city->id}", []],
            ['PUT', "/api/cities/{$city->id}", ['province_id' => $this->province->id, 'code' => '34.01', 'name' => 'Kota Baru']],
            ['PATCH', "/api/cities/{$city->id}", ['name' => 'Kota Baru']],
            ['DELETE', "/api/cities/{$city->id}", []],
        ];

        foreach ($requests as [$method, $uri, $payload]) {
            $this->json($method, $uri, $payload)
                ->assertStatus(401)
                ->assertExactJson(['message' => 'Unauthenticated.']);
        }
    }

    public function test_user_bisa_melihat_daftar_city_dan_city_per_province(): void
    {
        $this->makeCity('34.01', 'Kabupaten Kulon Progo');
        $this->makeCity('34.02', 'Kabupaten Bantul');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/cities')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', '34.01')
            ->assertJsonPath('meta.per_page', 10);

        $this->actingAs($this->user, 'api')
            ->getJson("/api/provinces/{$this->province->id}/cities")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.code', '34.02');
    }

    public function test_detail_city_dan_city_yang_tidak_ada_404(): void
    {
        $city = $this->makeCity();

        $this->actingAs($this->user, 'api')
            ->getJson("/api/cities/{$city->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.code', '34.01')
            ->assertJsonPath('data.province.code', 'DIY');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/cities/999999')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Data not found.']);
    }

    public function test_user_biasa_tidak_boleh_menulis_city(): void
    {
        $city = $this->makeCity();

        $forbidden = fn ($response) => $response
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);

        $forbidden($this->actingAs($this->user, 'api')->postJson('/api/cities', [
            'province_id' => $this->province->id,
            'code' => '34.90',
            'name' => 'Kota Terlarang',
        ]));
        $forbidden($this->actingAs($this->user, 'api')->putJson("/api/cities/{$city->id}", [
            'province_id' => $this->province->id,
            'code' => '34.01',
            'name' => 'Ubah Terlarang',
        ]));
        $forbidden($this->actingAs($this->user, 'api')->patchJson("/api/cities/{$city->id}", ['name' => 'Patch Terlarang']));
        $forbidden($this->actingAs($this->user, 'api')->deleteJson("/api/cities/{$city->id}"));

        $this->assertDatabaseMissing('cities', ['code' => '34.90']);
        $this->assertDatabaseHas('cities', ['id' => $city->id, 'name' => 'Kabupaten Kulon Progo', 'deleted_at' => null]);
    }

    public function test_operator_dan_admin_bisa_menambah_mengubah_dan_menghapus_city(): void
    {
        foreach ([$this->operator, $this->admin] as $actor) {
            $code = '34.9'.$actor->id;

            $created = $this->actingAs($actor, 'api')->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => $code,
                'name' => 'Kota '.$actor->role,
            ])
                ->assertStatus(201)
                ->assertJsonPath('data.code', $code);

            $id = $created->json('data.id');

            $this->actingAs($actor, 'api')->putJson("/api/cities/{$id}", [
                'province_id' => $this->province->id,
                'code' => $code,
                'name' => 'Kota PUT '.$actor->role,
            ])
                ->assertStatus(200)
                ->assertJsonPath('data.name', 'Kota PUT '.$actor->role);

            $this->actingAs($actor, 'api')->patchJson("/api/cities/{$id}", ['name' => 'Kota PATCH '.$actor->role])
                ->assertStatus(200)
                ->assertJsonPath('data.name', 'Kota PATCH '.$actor->role);

            $this->actingAs($actor, 'api')->deleteJson("/api/cities/{$id}")->assertStatus(204);
            $this->assertSoftDeleted('cities', ['id' => $id]);
        }
    }

    public function test_validasi_city_gagal_dibalas_422(): void
    {
        $this->makeCity();

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['province_id', 'code', 'name']);

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '34.01',
                'name' => 'Duplikat',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    }

    public function test_hapus_city_yang_masih_punya_district_ditolak_409(): void
    {
        $city = $this->makeCity();
        $district = District::create([
            'city_id' => $city->id,
            'code' => '34.01.01',
            'name' => 'Temon',
        ]);

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/cities/{$city->id}")
            ->assertStatus(409)
            ->assertExactJson(['message' => 'City still has districts.']);

        $this->assertDatabaseHas('cities', ['id' => $city->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('districts', ['id' => $district->id, 'deleted_at' => null]);
    }

    public function test_hapus_province_yang_masih_punya_city_ditolak_409(): void
    {
        $city = $this->makeCity();

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/provinces/{$this->province->id}")
            ->assertStatus(409)
            ->assertExactJson(['message' => 'Province still has cities.']);

        $this->assertDatabaseHas('provinces', ['id' => $this->province->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('cities', ['id' => $city->id, 'deleted_at' => null]);
    }
}
