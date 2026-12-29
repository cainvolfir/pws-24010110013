<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DistrictRequest;
use App\Http\Resources\DistrictResource;
use App\Models\City;
use App\Models\District;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

class DistrictController extends Controller
{
    /**
     * Daftar District.
     *
     * Mengembalikan District per halaman (10 data) diurutkan berdasarkan code.
     * Semua role yang login (admin, operator, user) boleh mengakses.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function index()
    {
        return DistrictResource::collection(District::orderBy('code')->paginate(10));
    }

    /**
     * Daftar District pada satu City.
     *
     * Mengembalikan District milik city tertentu, diurutkan berdasarkan code.
     * Semua role yang login boleh mengakses.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function byCity(City $city)
    {
        return DistrictResource::collection($city->districts()->orderBy('code')->paginate(10));
    }

    /**
     * Tambah District.
     *
     * Hanya admin dan operator yang boleh menambah district.
     */
    public function store(DistrictRequest $request)
    {
        $district = District::create($request->validated());

        return (new DistrictResource($district))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Detail District.
     *
     * Mengembalikan satu district beserta relasi city. Semua role yang login boleh mengakses.
     */
    public function show(District $district)
    {
        $district->load('city');

        return new DistrictResource($district);
    }

    /**
     * Ubah District.
     *
     * PUT mewajibkan semua field, PATCH boleh sebagian. Hanya admin dan operator yang boleh mengubah.
     */
    public function update(DistrictRequest $request, District $district)
    {
        $district->update($request->validated());

        return new DistrictResource($district);
    }

    /**
     * Hapus District.
     *
     * Soft delete, hanya admin dan operator.
     */
    public function destroy(District $district)
    {
        $district->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan District.
     *
     * Mengaktifkan kembali district yang sudah di-soft delete. Hanya admin yang boleh mengakses.
     */
    #[Response(404, 'District tidak ditemukan atau tidak sedang terhapus', type: 'array{message: string}')]
    #[Response(409, 'City induk sedang terhapus', type: 'array{message: string}')]
    public function restore(int $id)
    {
        $district = District::onlyTrashed()->findOrFail($id);

        abort_if(! $district->city()->exists(), 409, 'City is deleted.');

        $district->restore();

        return new DistrictResource($district);
    }
}
