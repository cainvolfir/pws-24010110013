<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Models\Province;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

class CityController extends Controller
{
    /**
     * Daftar City.
     *
     * Mengembalikan City per halaman (10 data) diurutkan berdasarkan code.
     * Semua role yang login (admin, operator, user) boleh mengakses.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function index()
    {
        return CityResource::collection(City::orderBy('code')->paginate(10));
    }

    /**
     * Daftar City pada satu Province.
     *
     * Mengembalikan City milik province tertentu, diurutkan berdasarkan code.
     * Semua role yang login boleh mengakses.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function byProvince(Province $province)
    {
        return CityResource::collection($province->cities()->orderBy('code')->paginate(10));
    }

    /**
     * Tambah City.
     *
     * Hanya admin dan operator yang boleh menambah city.
     */
    public function store(CityRequest $request)
    {
        $city = City::create($request->validated());

        return (new CityResource($city))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Detail City.
     *
     * Mengembalikan satu city beserta relasi province. Semua role yang login boleh mengakses.
     */
    public function show(City $city)
    {
        $city->load('province');

        return new CityResource($city);
    }

    /**
     * Ubah City.
     *
     * PUT mewajibkan semua field, PATCH boleh sebagian. Hanya admin dan operator yang boleh mengubah.
     */
    public function update(CityRequest $request, City $city)
    {
        $city->update($request->validated());

        return new CityResource($city);
    }

    /**
     * Hapus City.
     *
     * Soft delete, hanya admin dan operator. Ditolak 409 jika city masih punya district.
     */
    #[Response(409, 'City masih memiliki district', type: 'array{message: string}')]
    public function destroy(City $city)
    {
        abort_if($city->districts()->exists(), 409, 'City still has districts.');

        $city->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan City.
     *
     * Mengaktifkan kembali city yang sudah di-soft delete. Hanya admin yang boleh mengakses.
     */
    #[Response(404, 'City tidak ditemukan atau tidak sedang terhapus', type: 'array{message: string}')]
    #[Response(409, 'Province induk sedang terhapus', type: 'array{message: string}')]
    public function restore(int $id)
    {
        $city = City::onlyTrashed()->findOrFail($id);

        abort_if(! $city->province()->exists(), 409, 'Province is deleted.');

        $city->restore();

        return new CityResource($city);
    }
}
