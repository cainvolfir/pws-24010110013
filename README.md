# REST API Wilayah Indonesia — Tugas 1 & 2 Pemrograman Web Service

Implementasi REST API berjenjang untuk data wilayah **Province**, **City** (Kota/Kabupaten), dan **District** (Kecamatan) menggunakan **Laravel 13**.

## Identitas Mahasiswa

- **Nama:** I Made Satria Smara Wijaya
- **NIM:** 24010110013
- **Repository:** `pws-24010110013`

## Penentuan Provinsi Berdasarkan NIM

Rumus penentuan nomor provinsi:

$$\text{Nomor Provinsi} = (\text{dua digit terakhir NIM} \bmod 38) + 1$$

Perhitungan untuk NIM **24010110013**:

- Dua digit terakhir NIM = `13`
- `(13 mod 38) + 1 = 13 + 1 = 14`
- **Provinsi Nomor 14:** **DI Yogyakarta** (Kode Kemendagri: `34`, Kode Seeder: `DIY`)

## Cara Menjalankan Project

1. Clone repository ini dan masuk ke direktori project:
   ```bash
   git clone https://github.com/cainvolfir/pws-24010110013.git
   cd pws-24010110013
   ```
2. Install dependensi dan siapkan file environment:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
3. Sesuaikan konfigurasi database (`DB_DATABASE=webservice-laravel`) di `.env`, lalu jalankan migrasi dan seeder:
   ```bash
   php artisan migrate:fresh --seed
   ```
4. Jalankan server pengembangan:
   ```bash
   php artisan serve
   ```

## Daftar Endpoint REST API

Semua request API menggunakan prefix `/api` dan header `Accept: application/json`.

### 1. Endpoint City (`/api/cities`)

| Method | URL | Keterangan | Status Code |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/cities` | Daftar kota/kabupaten (paginasi 10 per halaman, urut `code`) | `200` |
| `GET` | `/api/provinces/{province}/cities` | Daftar kota/kabupaten pada satu provinsi (urut `code`) | `200` / `404` |
| `GET` | `/api/cities/{city}` | Detail kota/kabupaten beserta relasi `province` | `200` / `404` |
| `POST` | `/api/cities` | Tambah kota/kabupaten baru (`province_id`, `code`, `name`) | `201` / `422` |
| `PUT` | `/api/cities/{city}` | Ubah seluruh data kota/kabupaten (semua field wajib) | `200` / `404` / `422` |
| `PATCH` | `/api/cities/{city}` | Ubah sebagian data kota/kabupaten | `200` / `404` / `422` |
| `DELETE` | `/api/cities/{city}` | Hapus kota/kabupaten (soft delete; ditolak `409` jika masih punya kecamatan) | `204` / `404` / `409` |

### 2. Endpoint District (`/api/districts`)

| Method | URL | Keterangan | Status Code |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/districts` | Daftar kecamatan (paginasi 10 per halaman, urut `code`) | `200` |
| `GET` | `/api/cities/{city}/districts` | Daftar kecamatan pada satu kota/kabupaten (urut `code`) | `200` / `404` |
| `GET` | `/api/districts/{district}` | Detail kecamatan beserta relasi `city` | `200` / `404` |
| `POST` | `/api/districts` | Tambah kecamatan baru (`city_id`, `code`, `name`) | `201` / `422` |
| `PUT` | `/api/districts/{district}` | Ubah seluruh data kecamatan (semua field wajib) | `200` / `404` / `422` |
| `PATCH` | `/api/districts/{district}` | Ubah sebagian data kecamatan | `200` / `404` / `422` |
| `DELETE` | `/api/districts/{district}` | Hapus kecamatan (soft delete) | `204` / `404` |

### 3. Proteksi Hapus Province (`/api/provinces/{province}`)

| Method | URL | Keterangan | Status Code |
| :--- | :--- | :--- | :--- |
| `DELETE` | `/api/provinces/{province}` | Ditolak jika provinsi masih memiliki data `cities` (`Province still has cities.`) | `204` / `404` / `409` |

## Tugas 3: Mengamankan API Wilayah dengan JWT dan Hak Akses

Semua endpoint wilayah (termasuk `GET`) wajib menyertakan header `Authorization: Bearer <token>` hasil login di `/api/auth/login`.

### Akun Uji (Seeder)

| Email | Password | Role |
| :--- | :--- | :--- |
| `admin@example.com` | `admin123` | `admin` |
| `operator@example.com` | `operator123` | `operator` |
| `user@example.com` | `user123` | `user` |

Kolom `role` tidak termasuk `fillable`, sehingga tidak dapat diisi lewat mass assignment.

### Gate dan Hak Akses per Role

| Gate | Role yang diizinkan |
| :--- | :--- |
| `manage-provinces` | `admin` |
| `manage-regions` | `admin`, `operator` |
| `restore-regions` | `admin` |

| Aksi | `admin` | `operator` | `user` | Tanpa token |
| :--- | :--- | :--- | :--- | :--- |
| `GET` provinces, cities, districts, nested | `200` | `200` | `200` | `401` |
| `POST`/`PUT`/`PATCH`/`DELETE` provinces | `201`/`200`/`200`/`204` | `403` | `403` | `401` |
| `POST`/`PUT`/`PATCH`/`DELETE` cities dan districts | `201`/`200`/`200`/`204` | `201`/`200`/`200`/`204` | `403` | `401` |
| `POST` restore cities dan districts | `200` | `403` | `403` | `401` |

Format error verbatim:

- `401` tanpa token atau token rusak: `{"message": "Unauthenticated."}`
- `403` role tidak berwenang: `{"message": "This action is unauthorized."}`

### Endpoint Restore (khusus `admin`)

| Method | URL | Keterangan | Status Code |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/cities/{id}/restore` | Aktifkan kembali kota/kabupaten yang di-soft delete; ditolak `409` jika provinsi induk terhapus (`Province is deleted.`) | `200` / `403` / `404` / `409` |
| `POST` | `/api/districts/{id}/restore` | Aktifkan kembali kecamatan yang di-soft delete; ditolak `409` jika kota induk terhapus (`City is deleted.`) | `200` / `403` / `404` / `409` |

Restore mengembalikan `404` `{"message": "Data not found."}` jika ID tidak ada atau data tidak sedang terhapus.

### Contoh Respons Nyata

Restore kota berhasil (`200 OK`):

```json
{"data":{"id":1,"province_id":3,"code":"34.01","name":"Kabupaten Kulon Progo","created_at":"2026-12-20T04:15:47.000000Z","updated_at":"2026-12-20T04:15:48.000000Z"}}
```

Restore kecamatan berhasil (`200 OK`):

```json
{"data":{"id":1,"city_id":1,"code":"34.01.01","name":"Temon","created_at":"2026-12-20T04:15:47.000000Z","updated_at":"2026-12-20T04:15:48.000000Z"}}
```

Restore kota ditolak karena provinsi induk terhapus (`409 Conflict`):

```json
{"message":"Province is deleted."}
```

Restore kecamatan ditolak karena kota induk terhapus (`409 Conflict`):

```json
{"message":"City is deleted."}
```
