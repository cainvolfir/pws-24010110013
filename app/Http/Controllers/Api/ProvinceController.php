<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProvinceRequest;
use App\Http\Resources\ProvinceResource;
use App\Models\Province;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

class ProvinceController extends Controller
{
    /**
     * Daftar Province.
     *
     * Mengembalikan Province per halaman (10 data) diurutkan berdasarkan id.
     * Semua role yang login (admin, operator, user) boleh mengakses.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function index()
    {
        return ProvinceResource::collection(Province::orderBy('id')->paginate(10));
    }

    /**
     * Tambah Province.
     *
     * Hanya admin yang boleh menambah province.
     */
    public function store(ProvinceRequest $request)
    {
        $province = Province::create($request->validated());

        return (new ProvinceResource($province))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Detail Province.
     *
     * Mengembalikan satu province berdasarkan id. Semua role yang login boleh mengakses.
     */
    public function show(Province $province)
    {
        return new ProvinceResource($province);
    }

    /**
     * Ubah Province.
     *
     * PUT mewajibkan semua field, PATCH boleh sebagian. Hanya admin yang boleh mengubah.
     */
    public function update(ProvinceRequest $request, Province $province)
    {
        $province->update($request->validated());

        return new ProvinceResource($province);
    }

    /**
     * Hapus Province.
     *
     * Soft delete, hanya admin. Ditolak 409 jika province masih punya city.
     */
    #[Response(409, 'Province masih memiliki city', type: 'array{message: string}')]
    public function destroy(Province $province)
    {
        // Tugas 1: province yang masih punya city tidak boleh dihapus
        abort_if($province->cities()->exists(), 409, 'Province still has cities.');

        $province->delete();

        return response()->noContent();
    }
}
