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

test('menampilkan daftar city urut berdasarkan code beserta meta pagination', function () {
    $this->getJson('/api/cities')
        ->assertStatus(200)
        ->assertJsonStructure(['data', 'links', 'meta'])
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.code', '34.01')
        ->assertJsonPath('data.4.code', '34.71')
        ->assertJsonPath('meta.per_page', 10);
});

test('menampilkan daftar city milik satu province urut berdasarkan code', function () {
    $diy = Province::where('code', 'DIY')->firstOrFail();

    $this->getJson("/api/provinces/{$diy->id}/cities")
        ->assertStatus(200)
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.code', '34.01')
        ->assertJsonPath('data.4.code', '34.71');
});

test('membalas 404 saat menampilkan city dari province yang tidak ada', function () {
    $this->getJson('/api/provinces/999999/cities')
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);
});

test('menampilkan detail city beserta relasi province-nya', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->getJson("/api/cities/{$city->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.code', '34.01')
        ->assertJsonPath('data.province.code', 'DIY');
});

test('membalas 404 untuk city yang tidak ada', function () {
    $this->getJson('/api/cities/999999')
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);
});

test('membuat city baru', function () {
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

test('menolak code city yang duplikat', function () {
    $diy = Province::where('code', 'DIY')->firstOrFail();

    $this->postJson('/api/cities', [
        'province_id' => $diy->id,
        'code' => '34.01',
        'name' => 'Duplikat',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('code');
});

test('menolak province id yang tidak ada saat membuat city', function () {
    $this->postJson('/api/cities', [
        'province_id' => 999999,
        'code' => '34.98',
        'name' => 'Tanpa Provinsi',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('province_id');
});

test('menolak province id yang sudah di-soft delete saat membuat city', function () {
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

test('menolak PUT parsial untuk city', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->putJson("/api/cities/{$city->id}", ['name' => 'Only Name'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['province_id', 'code']);
});

test('memperbarui city dengan payload PUT lengkap', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->putJson("/api/cities/{$city->id}", [
        'province_id' => $city->province_id,
        'code' => '34.01',
        'name' => 'Kabupaten Kulon Progo Baru',
    ])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Kabupaten Kulon Progo Baru');
});

test('mengubah city sebagian dengan PATCH tanpa mengubah code', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->patchJson("/api/cities/{$city->id}", ['name' => 'Updated City'])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Updated City')
        ->assertJsonPath('data.code', '34.01');
});

test('melakukan soft delete pada city yang tidak punya district', function () {
    $diy = Province::where('code', 'DIY')->firstOrFail();
    $city = City::create([
        'province_id' => $diy->id,
        'code' => '34.88',
        'name' => 'Kota Kosong',
    ]);

    $this->deleteJson("/api/cities/{$city->id}")->assertStatus(204);

    $this->assertSoftDeleted('cities', ['id' => $city->id]);
});

test('menolak hapus city yang masih memiliki district', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->deleteJson("/api/cities/{$city->id}")
        ->assertStatus(409)
        ->assertJson(['message' => 'City still has districts.']);
});

test('menolak hapus province yang masih memiliki city', function () {
    $diy = Province::where('code', 'DIY')->firstOrFail();

    $this->deleteJson("/api/provinces/{$diy->id}")
        ->assertStatus(409)
        ->assertJson(['message' => 'Province still has cities.']);
});

test('menampilkan daftar district urut berdasarkan code beserta meta pagination', function () {
    $this->getJson('/api/districts')
        ->assertStatus(200)
        ->assertJsonStructure(['data', 'links', 'meta'])
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('data.0.code', '34.01.01')
        ->assertJsonPath('meta.per_page', 10);
});

test('menampilkan daftar district milik satu city urut berdasarkan code', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->getJson("/api/cities/{$city->id}/districts")
        ->assertStatus(200)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.code', '34.01.01')
        ->assertJsonPath('data.1.code', '34.01.02');
});

test('membalas 404 saat menampilkan district dari city yang tidak ada', function () {
    $this->getJson('/api/cities/999999/districts')
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);
});

test('menampilkan detail district beserta relasi city-nya', function () {
    $district = District::where('code', '34.01.01')->firstOrFail();

    $this->getJson("/api/districts/{$district->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.code', '34.01.01')
        ->assertJsonPath('data.city.code', '34.01');
});

test('membalas 404 untuk district yang tidak ada', function () {
    $this->getJson('/api/districts/999999')
        ->assertStatus(404)
        ->assertJson(['message' => 'Data not found.']);
});

test('membuat district baru', function () {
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

test('menolak code district yang duplikat', function () {
    $city = City::where('code', '34.01')->firstOrFail();

    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => '34.01.01',
        'name' => 'Duplikat',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('code');
});

test('menolak city id yang tidak ada saat membuat district', function () {
    $this->postJson('/api/districts', [
        'city_id' => 999999,
        'code' => '34.01.98',
        'name' => 'Tanpa Kota',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('city_id');
});

test('menolak city id yang sudah di-soft delete saat membuat district', function () {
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

test('menolak PUT parsial untuk district', function () {
    $district = District::where('code', '34.01.01')->firstOrFail();

    $this->putJson("/api/districts/{$district->id}", ['name' => 'Only Name'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['city_id', 'code']);
});

test('memperbarui district dengan payload PUT lengkap', function () {
    $district = District::where('code', '34.01.01')->firstOrFail();

    $this->putJson("/api/districts/{$district->id}", [
        'city_id' => $district->city_id,
        'code' => '34.01.01',
        'name' => 'Temon Baru',
    ])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Temon Baru');
});

test('mengubah district sebagian dengan PATCH tanpa mengubah code', function () {
    $district = District::where('code', '34.01.01')->firstOrFail();

    $this->patchJson("/api/districts/{$district->id}", ['name' => 'Updated District'])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Updated District')
        ->assertJsonPath('data.code', '34.01.01');
});

test('melakukan soft delete pada district', function () {
    $district = District::where('code', '34.01.01')->firstOrFail();

    $this->deleteJson("/api/districts/{$district->id}")->assertStatus(204);

    $this->assertSoftDeleted('districts', ['id' => $district->id]);
});
