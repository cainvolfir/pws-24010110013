<?php

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->withToken(auth('api')->login($admin));
});

it('lists cities sorted by code with pagination meta', function () {
    $this->getJson('/api/cities')
        ->assertStatus(200)
        ->assertJsonStructure(['data', 'links', 'meta'])
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.code', '34.01')
        ->assertJsonPath('data.4.code', '34.71')
        ->assertJsonPath('meta.per_page', 10);
});

it('lists cities of a province sorted by code', function () {
    $diy = Province::where('code', 'DIY')->firstOrFail();

    $this->getJson("/api/provinces/{$diy->id}/cities")
        ->assertStatus(200)
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.code', '34.01')
        ->assertJsonPath('data.4.code', '34.71');
});

it('returns 404 when listing cities of a missing province', function () {
    $this->getJson('/api/provinces/999999/cities')
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);
});

it('shows a city with its province relation', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->getJson("/api/cities/{$city->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.code', '34.01')
        ->assertJsonPath('data.province.code', 'DIY');
});

it('returns 404 for a missing city', function () {
    $this->getJson('/api/cities/999999')
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);
});

it('creates a city', function () {
    $diy = Province::where('code', 'DIY')->firstOrFail();

    $this->postJson('/api/cities', [
        'province_id' => $diy->id,
        'code' => '34.99',
        'name' => 'Kota Baru',
    ])
        ->assertStatus(201)
        ->assertJsonPath('data.code', '34.99');

    $this->assertDatabaseHas('cities', ['code' => '34.99']);
});

it('rejects a duplicate city code', function () {
    $diy = Province::where('code', 'DIY')->firstOrFail();

    $this->postJson('/api/cities', [
        'province_id' => $diy->id,
        'code' => '34.01',
        'name' => 'Duplikat',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('code');
});

it('rejects a non-existent province id for a city', function () {
    $this->postJson('/api/cities', [
        'province_id' => 999999,
        'code' => '34.98',
        'name' => 'Tanpa Provinsi',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('province_id');
});

it('rejects a soft-deleted province id for a city', function () {
    $diy = Province::where('code', 'DIY')->firstOrFail();
    $diy->delete();

    $this->postJson('/api/cities', [
        'province_id' => $diy->id,
        'code' => '34.97',
        'name' => 'Provinsi Terhapus',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('province_id');
});

it('rejects a partial PUT for a city', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->putJson("/api/cities/{$city->id}", ['name' => 'Only Name'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['province_id', 'code']);
});

it('updates a city with a full PUT payload', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->putJson("/api/cities/{$city->id}", [
        'province_id' => $city->province_id,
        'code' => '34.01',
        'name' => 'Kabupaten Kulon Progo Baru',
    ])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Kabupaten Kulon Progo Baru');
});

it('patches a city partially and preserves the code', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->patchJson("/api/cities/{$city->id}", ['name' => 'Updated City'])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Updated City')
        ->assertJsonPath('data.code', '34.01');
});

it('soft deletes a city without districts', function () {
    $diy = Province::where('code', 'DIY')->firstOrFail();
    $city = City::create([
        'province_id' => $diy->id,
        'code' => '34.88',
        'name' => 'Kota Kosong',
    ]);

    $this->deleteJson("/api/cities/{$city->id}")->assertStatus(204);

    $this->assertSoftDeleted('cities', ['id' => $city->id]);
});

it('blocks deleting a city that still has districts', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->deleteJson("/api/cities/{$city->id}")
        ->assertStatus(409)
        ->assertJson(['message' => 'City still has districts.']);
});

it('blocks deleting a province that still has cities', function () {
    $diy = Province::where('code', 'DIY')->firstOrFail();

    $this->deleteJson("/api/provinces/{$diy->id}")
        ->assertStatus(409)
        ->assertJson(['message' => 'Province still has cities.']);
});

it('lists districts sorted by code with pagination meta', function () {
    $this->getJson('/api/districts')
        ->assertStatus(200)
        ->assertJsonStructure(['data', 'links', 'meta'])
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('data.0.code', '34.01.01')
        ->assertJsonPath('meta.per_page', 10);
});

it('lists districts of a city sorted by code', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->getJson("/api/cities/{$city->id}/districts")
        ->assertStatus(200)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.code', '34.01.01')
        ->assertJsonPath('data.1.code', '34.01.02');
});

it('returns 404 when listing districts of a missing city', function () {
    $this->getJson('/api/cities/999999/districts')
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);
});

it('shows a district with its city relation', function () {
    $district = District::where('code', '34.01.01')->firstOrFail();

    $this->getJson("/api/districts/{$district->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.code', '34.01.01')
        ->assertJsonPath('data.city.code', '34.01');
});

it('returns 404 for a missing district', function () {
    $this->getJson('/api/districts/999999')
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);
});

it('creates a district', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => '34.01.99',
        'name' => 'Kecamatan Baru',
    ])
        ->assertStatus(201)
        ->assertJsonPath('data.code', '34.01.99');

    $this->assertDatabaseHas('districts', ['code' => '34.01.99']);
});

it('rejects a duplicate district code', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => '34.01.01',
        'name' => 'Duplikat',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('code');
});

it('rejects a non-existent city id for a district', function () {
    $this->postJson('/api/districts', [
        'city_id' => 999999,
        'code' => '34.01.98',
        'name' => 'Tanpa Kota',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('city_id');
});

it('rejects a soft-deleted city id for a district', function () {
    $city = City::where('code', '34.01')->firstOrFail();
    $city->delete();

    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => '34.01.97',
        'name' => 'Kota Terhapus',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('city_id');
});

it('rejects a partial PUT for a district', function () {
    $district = District::where('code', '34.01.01')->firstOrFail();

    $this->putJson("/api/districts/{$district->id}", ['name' => 'Only Name'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['city_id', 'code']);
});

it('updates a district with a full PUT payload', function () {
    $district = District::where('code', '34.01.01')->firstOrFail();

    $this->putJson("/api/districts/{$district->id}", [
        'city_id' => $district->city_id,
        'code' => '34.01.01',
        'name' => 'Temon Baru',
    ])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Temon Baru');
});

it('patches a district partially and preserves the code', function () {
    $district = District::where('code', '34.01.01')->firstOrFail();

    $this->patchJson("/api/districts/{$district->id}", ['name' => 'Updated District'])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Updated District')
        ->assertJsonPath('data.code', '34.01.01');
});

it('soft deletes a district', function () {
    $district = District::where('code', '34.01.01')->firstOrFail();

    $this->deleteJson("/api/districts/{$district->id}")->assertStatus(204);

    $this->assertSoftDeleted('districts', ['id' => $district->id]);
});
