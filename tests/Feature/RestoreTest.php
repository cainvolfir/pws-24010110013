<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoreTest extends TestCase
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

    private function trashedCity(): City
    {
        $city = City::create([
            'province_id' => $this->province->id,
            'code' => '34.01',
            'name' => 'Kabupaten Kulon Progo',
        ]);
        $city->delete();

        return $city;
    }

    private function trashedDistrict(?City $city = null): District
    {
        $city ??= City::create([
            'province_id' => $this->province->id,
            'code' => '34.01',
            'name' => 'Kabupaten Kulon Progo',
        ]);

        $district = District::create([
            'city_id' => $city->id,
            'code' => '34.01.01',
            'name' => 'Temon',
        ]);
        $district->delete();

        return $district;
    }

    public function test_tanpa_token_restore_ditolak_401(): void
    {
        $city = $this->trashedCity();
        $district = $this->trashedDistrict($city);

        $this->postJson("/api/cities/{$city->id}/restore")
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Unauthenticated.']);

        $this->postJson("/api/districts/{$district->id}/restore")
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_user_dan_operator_tidak_boleh_restore(): void
    {
        $city = $this->trashedCity();
        $district = $this->trashedDistrict($city);

        foreach ([$this->user, $this->operator] as $actor) {
            $this->actingAs($actor, 'api')
                ->postJson("/api/cities/{$city->id}/restore")
                ->assertStatus(403)
                ->assertExactJson(['message' => 'This action is unauthorized.']);

            $this->actingAs($actor, 'api')
                ->postJson("/api/districts/{$district->id}/restore")
                ->assertStatus(403)
                ->assertExactJson(['message' => 'This action is unauthorized.']);
        }

        $this->assertSoftDeleted('cities', ['id' => $city->id]);
        $this->assertSoftDeleted('districts', ['id' => $district->id]);
    }

    public function test_admin_bisa_restore_city_dan_district(): void
    {
        $city = $this->trashedCity();
        $district = $this->trashedDistrict($city);

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$city->id}/restore")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $city->id)
            ->assertJsonPath('data.code', '34.01');

        $this->assertDatabaseHas('cities', ['id' => $city->id, 'deleted_at' => null]);

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$district->id}/restore")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $district->id)
            ->assertJsonPath('data.code', '34.01.01');

        $this->assertDatabaseHas('districts', ['id' => $district->id, 'deleted_at' => null]);
    }

    public function test_restore_id_yang_tidak_ada_dibalas_404(): void
    {
        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities/999999/restore')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Data not found.']);

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/districts/999999/restore')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Data not found.']);
    }

    public function test_restore_city_dengan_province_terhapus_ditolak_409(): void
    {
        $city = $this->trashedCity();
        $this->province->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$city->id}/restore")
            ->assertStatus(409)
            ->assertExactJson(['message' => 'Province is deleted.']);

        $this->assertSoftDeleted('cities', ['id' => $city->id]);
    }

    public function test_restore_district_dengan_city_terhapus_ditolak_409(): void
    {
        $city = City::create([
            'province_id' => $this->province->id,
            'code' => '34.01',
            'name' => 'Kabupaten Kulon Progo',
        ]);
        $district = $this->trashedDistrict($city);
        $city->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$district->id}/restore")
            ->assertStatus(409)
            ->assertExactJson(['message' => 'City is deleted.']);

        $this->assertSoftDeleted('districts', ['id' => $district->id]);
    }
}
