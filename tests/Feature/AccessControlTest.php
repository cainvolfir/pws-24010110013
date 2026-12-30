<?php

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function tokenFor(string $email): string
{
    return auth('api')->login(User::where('email', $email)->firstOrFail());
}

test('menyiapkan akun admin, operator, dan user dengan kredensial sesuai ketentuan', function () {
    expect(User::where('email', 'admin@example.com')->firstOrFail()->role)->toBe('admin');
    expect(User::where('email', 'operator@example.com')->firstOrFail()->role)->toBe('operator');
    expect(User::where('email', 'user@example.com')->firstOrFail()->role)->toBe('user');

    expect(Hash::check('admin123', User::where('email', 'admin@example.com')->value('password')))->toBeTrue();
    expect(Hash::check('operator123', User::where('email', 'operator@example.com')->value('password')))->toBeTrue();
    expect(Hash::check('user123', User::where('email', 'user@example.com')->value('password')))->toBeTrue();

    $this->postJson('/api/auth/login', ['email' => 'operator@example.com', 'password' => 'operator123'])
        ->assertStatus(200)
        ->assertJsonStructure(['access_token', 'token_type', 'expires_in']);
});

test('menampilkan isOperator hanya untuk akun operator', function () {
    expect(User::where('email', 'admin@example.com')->firstOrFail()->isOperator())->toBeFalse();
    expect(User::where('email', 'operator@example.com')->firstOrFail()->isOperator())->toBeTrue();
    expect(User::where('email', 'user@example.com')->firstOrFail()->isOperator())->toBeFalse();
});

test('tidak memasukkan role ke fillable agar tidak bisa diisi massal', function () {
    expect((new User)->getFillable())->not->toContain('role');

    $user = User::create([
        'name' => 'Mass Assigned',
        'email' => 'mass@example.com',
        'password' => 'secret123',
        'role' => 'admin',
    ]);
    $user->refresh();

    expect($user->role)->toBe('user');
});

test('mewajibkan token valid di setiap endpoint city, district, dan province', function () {
    $province = Province::where('code', 'DIY')->firstOrFail();
    $city = City::where('code', '34.01')->firstOrFail();
    $district = District::where('code', '34.01.01')->firstOrFail();

    $endpoints = [
        ['GET', '/api/provinces', []],
        ['GET', "/api/provinces/{$province->id}", []],
        ['GET', "/api/provinces/{$province->id}/cities", []],
        ['GET', '/api/cities', []],
        ['GET', "/api/cities/{$city->id}", []],
        ['GET', "/api/cities/{$city->id}/districts", []],
        ['GET', '/api/districts', []],
        ['GET', "/api/districts/{$district->id}", []],
        ['POST', '/api/provinces', ['code' => 'XX', 'name' => 'Baru']],
        ['PUT', "/api/provinces/{$province->id}", ['code' => 'DIY', 'name' => 'Baru']],
        ['PATCH', "/api/provinces/{$province->id}", ['name' => 'Baru']],
        ['DELETE', "/api/provinces/{$province->id}", []],
        ['POST', '/api/cities', ['province_id' => $province->id, 'code' => '34.90', 'name' => 'Baru']],
        ['PUT', "/api/cities/{$city->id}", ['province_id' => $province->id, 'code' => '34.01', 'name' => 'Baru']],
        ['PATCH', "/api/cities/{$city->id}", ['name' => 'Baru']],
        ['DELETE', "/api/cities/{$city->id}", []],
        ['POST', "/api/cities/{$city->id}/restore", []],
        ['POST', '/api/districts', ['city_id' => $city->id, 'code' => '34.01.90', 'name' => 'Baru']],
        ['PUT', "/api/districts/{$district->id}", ['city_id' => $city->id, 'code' => '34.01.01', 'name' => 'Baru']],
        ['PATCH', "/api/districts/{$district->id}", ['name' => 'Baru']],
        ['DELETE', "/api/districts/{$district->id}", []],
        ['POST', "/api/districts/{$district->id}/restore", []],
    ];

    foreach ($endpoints as [$method, $uri, $payload]) {
        $this->flushHeaders();
        $this->json($method, $uri, $payload)
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Unauthenticated.']);

        $this->withHeader('Authorization', 'Bearer corrupted.token.value');
        $this->json($method, $uri, $payload)
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }
});

test('mengizinkan user membaca semua region tetapi menolak semua write dan restore', function () {
    $province = Province::where('code', 'DIY')->firstOrFail();
    $city = City::where('code', '34.01')->firstOrFail();
    $district = District::where('code', '34.01.01')->firstOrFail();

    $token = tokenFor('user@example.com');

    $this->withToken($token)->getJson('/api/provinces')->assertStatus(200);
    $this->withToken($token)->getJson("/api/provinces/{$province->id}/cities")->assertStatus(200);
    $this->withToken($token)->getJson('/api/cities')->assertStatus(200);
    $this->withToken($token)->getJson("/api/cities/{$city->id}/districts")->assertStatus(200);
    $this->withToken($token)->getJson('/api/districts')->assertStatus(200);

    $forbidden = fn ($response) => $response
        ->assertStatus(403)
        ->assertExactJson(['message' => 'This action is unauthorized.']);

    $forbidden($this->withToken($token)->postJson('/api/provinces', ['code' => 'XX', 'name' => 'Baru']));
    $forbidden($this->withToken($token)->putJson("/api/provinces/{$province->id}", ['code' => 'DIY', 'name' => 'Baru']));
    $forbidden($this->withToken($token)->patchJson("/api/provinces/{$province->id}", ['name' => 'Baru']));
    $forbidden($this->withToken($token)->deleteJson("/api/provinces/{$province->id}"));

    $forbidden($this->withToken($token)->postJson('/api/cities', ['province_id' => $province->id, 'code' => '34.90', 'name' => 'Baru']));
    $forbidden($this->withToken($token)->putJson("/api/cities/{$city->id}", ['province_id' => $province->id, 'code' => '34.01', 'name' => 'Baru']));
    $forbidden($this->withToken($token)->patchJson("/api/cities/{$city->id}", ['name' => 'Baru']));
    $forbidden($this->withToken($token)->deleteJson("/api/cities/{$city->id}"));

    $forbidden($this->withToken($token)->postJson('/api/districts', ['city_id' => $city->id, 'code' => '34.01.90', 'name' => 'Baru']));
    $forbidden($this->withToken($token)->putJson("/api/districts/{$district->id}", ['city_id' => $city->id, 'code' => '34.01.01', 'name' => 'Baru']));
    $forbidden($this->withToken($token)->patchJson("/api/districts/{$district->id}", ['name' => 'Baru']));
    $forbidden($this->withToken($token)->deleteJson("/api/districts/{$district->id}"));

    $district->delete();
    $forbidden($this->withToken($token)->postJson("/api/districts/{$district->id}/restore"));
    $this->assertSoftDeleted('districts', ['id' => $district->id]);

    expect($province->fresh()->name)->toBe('DI Yogyakarta');
    expect($city->fresh()->name)->toBe('Kabupaten Kulon Progo');
    expect(City::where('code', '34.90')->exists())->toBeFalse();
    expect(Province::where('code', 'XX')->exists())->toBeFalse();
});

test('mengizinkan operator mengelola city dan district tetapi bukan province maupun restore', function () {
    $province = Province::where('code', 'DIY')->firstOrFail();
    $city = City::where('code', '34.01')->firstOrFail();
    $district = District::where('code', '34.01.01')->firstOrFail();

    $token = tokenFor('operator@example.com');

    $this->withToken($token)->getJson('/api/provinces')->assertStatus(200);
    $this->withToken($token)->getJson("/api/provinces/{$province->id}/cities")->assertStatus(200);
    $this->withToken($token)->getJson('/api/cities')->assertStatus(200);
    $this->withToken($token)->getJson("/api/cities/{$city->id}/districts")->assertStatus(200);
    $this->withToken($token)->getJson('/api/districts')->assertStatus(200);

    $forbidden = fn ($response) => $response
        ->assertStatus(403)
        ->assertExactJson(['message' => 'This action is unauthorized.']);

    $forbidden($this->withToken($token)->postJson('/api/provinces', ['code' => 'XX', 'name' => 'Baru']));
    $forbidden($this->withToken($token)->putJson("/api/provinces/{$province->id}", ['code' => 'DIY', 'name' => 'Baru']));
    $forbidden($this->withToken($token)->patchJson("/api/provinces/{$province->id}", ['name' => 'Baru']));
    $forbidden($this->withToken($token)->deleteJson("/api/provinces/{$province->id}"));

    $created = $this->withToken($token)->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => '34.90',
        'name' => 'Kota Operator',
    ])->assertStatus(201);

    $newCityId = $created->json('data.id');
    $this->withToken($token)->putJson("/api/cities/{$newCityId}", [
        'province_id' => $province->id,
        'code' => '34.90',
        'name' => 'Kota Operator PUT',
    ])->assertStatus(200)->assertJsonPath('data.name', 'Kota Operator PUT');

    $this->withToken($token)->patchJson("/api/cities/{$city->id}", ['name' => 'Kulon Progo Operator'])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Kulon Progo Operator');
    $this->withToken($token)->deleteJson("/api/cities/{$newCityId}")->assertStatus(204);
    $this->assertSoftDeleted('cities', ['id' => $newCityId]);

    $createdDistrict = $this->withToken($token)->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => '34.01.90',
        'name' => 'Kecamatan Operator',
    ])->assertStatus(201);
    $newDistrictId = $createdDistrict->json('data.id');

    $this->withToken($token)->putJson("/api/districts/{$newDistrictId}", [
        'city_id' => $city->id,
        'code' => '34.01.90',
        'name' => 'Kecamatan Operator PUT',
    ])->assertStatus(200)->assertJsonPath('data.name', 'Kecamatan Operator PUT');

    $this->withToken($token)->patchJson("/api/districts/{$district->id}", ['name' => 'Temon Operator'])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Temon Operator');
    $this->withToken($token)->deleteJson("/api/districts/{$newDistrictId}")->assertStatus(204);
    $this->assertSoftDeleted('districts', ['id' => $newDistrictId]);

    $district->delete();
    $forbidden($this->withToken($token)->postJson("/api/districts/{$district->id}/restore"));
    $this->assertSoftDeleted('districts', ['id' => $district->id]);

    $newCity = City::create(['province_id' => $province->id, 'code' => '34.91', 'name' => 'Kota Trashed']);
    $newCity->delete();
    $forbidden($this->withToken($token)->postJson("/api/cities/{$newCity->id}/restore"));
    $this->assertSoftDeleted('cities', ['id' => $newCity->id]);

    expect(Province::where('code', 'XX')->exists())->toBeFalse();
});

test('memberi admin akses penuh dan memulihkan city serta district yang terhapus', function () {
    $province = Province::where('code', 'DIY')->firstOrFail();
    $city = City::where('code', '34.01')->firstOrFail();
    $district = District::where('code', '34.01.01')->firstOrFail();

    $token = tokenFor('admin@example.com');

    $this->withToken($token)->patchJson("/api/provinces/{$province->id}", ['name' => 'DIY Admin'])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'DIY Admin');

    $city->delete();
    $this->assertSoftDeleted('cities', ['id' => $city->id]);

    $this->withToken($token)->postJson("/api/cities/{$city->id}/restore")
        ->assertStatus(200)
        ->assertJsonPath('data.id', $city->id)
        ->assertJsonPath('data.code', '34.01')
        ->assertJsonPath('data.name', 'Kabupaten Kulon Progo');
    expect(City::find($city->id))->not->toBeNull();
    expect(City::withTrashed()->find($city->id)->deleted_at)->toBeNull();

    $district->delete();
    $this->withToken($token)->postJson("/api/districts/{$district->id}/restore")
        ->assertStatus(200)
        ->assertJsonPath('data.id', $district->id)
        ->assertJsonPath('data.code', '34.01.01')
        ->assertJsonPath('data.name', 'Temon');
    expect(District::find($district->id))->not->toBeNull();
    expect(District::withTrashed()->find($district->id)->deleted_at)->toBeNull();
});

test('menolak restore dengan 404 untuk data yang tidak ada maupun yang masih aktif', function () {
    $token = tokenFor('admin@example.com');

    $this->withToken($token)->postJson('/api/cities/999999/restore')
        ->assertStatus(404)
        ->assertExactJson(['message' => 'Data not found.']);
    $this->withToken($token)->postJson('/api/districts/999999/restore')
        ->assertStatus(404)
        ->assertExactJson(['message' => 'Data not found.']);

    $city = City::where('code', '34.01')->firstOrFail();
    $district = District::where('code', '34.01.01')->firstOrFail();

    $this->withToken($token)->postJson("/api/cities/{$city->id}/restore")
        ->assertStatus(404)
        ->assertExactJson(['message' => 'Data not found.']);
    $this->withToken($token)->postJson("/api/districts/{$district->id}/restore")
        ->assertStatus(404)
        ->assertExactJson(['message' => 'Data not found.']);

    $city->delete();
    $this->withToken($token)->postJson("/api/cities/{$city->id}/restore")->assertStatus(200);
    $this->withToken($token)->postJson("/api/cities/{$city->id}/restore")
        ->assertStatus(404)
        ->assertExactJson(['message' => 'Data not found.']);
});

test('menolak restore city yang province-nya sudah dihapus', function () {
    $province = Province::where('code', 'DIY')->firstOrFail();
    $city = City::where('code', '34.01')->firstOrFail();

    $city->delete();
    $province->delete();

    $this->withToken(tokenFor('admin@example.com'))
        ->postJson("/api/cities/{$city->id}/restore")
        ->assertStatus(409)
        ->assertExactJson(['message' => 'Province is deleted.']);

    $this->assertSoftDeleted('cities', ['id' => $city->id]);
});

test('menolak restore district yang city-nya sudah dihapus', function () {
    $city = City::where('code', '34.01')->firstOrFail();
    $district = District::where('code', '34.01.01')->firstOrFail();

    $district->delete();
    $city->delete();

    $this->withToken(tokenFor('admin@example.com'))
        ->postJson("/api/districts/{$district->id}/restore")
        ->assertStatus(409)
        ->assertExactJson(['message' => 'City is deleted.']);

    $this->assertSoftDeleted('districts', ['id' => $district->id]);
});

test('menjaga aturan tugas 1 dan 2 tetap berlaku untuk admin', function () {
    $province = Province::where('code', 'DIY')->firstOrFail();
    $city = City::where('code', '34.01')->firstOrFail();
    $token = tokenFor('admin@example.com');

    $this->withToken($token)->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => '34.01',
        'name' => 'Duplikat',
    ])->assertStatus(422)->assertJsonValidationErrors('code');

    $this->withToken($token)->putJson("/api/cities/{$city->id}", ['name' => 'Only Name'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['province_id', 'code']);

    $this->withToken($token)->getJson('/api/cities/999999')
        ->assertStatus(404)
        ->assertExactJson(['message' => 'Data not found.']);

    $this->withToken($token)->deleteJson("/api/provinces/{$province->id}")
        ->assertStatus(409)
        ->assertExactJson(['message' => 'Province still has cities.']);

    $this->withToken($token)->deleteJson("/api/cities/{$city->id}")
        ->assertStatus(409)
        ->assertExactJson(['message' => 'City still has districts.']);
});
