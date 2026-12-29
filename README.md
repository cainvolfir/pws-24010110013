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

## Tugas 4: Audit Log, Dokumentasi Scramble, dan Pengujian Otomatis

### Audit Log

Perubahan data wilayah dicatat oleh `App\Observers\AuditObserver` yang dipasang lewat atribut `#[ObservedBy]` pada model `Province`, `City`, dan `District`. Event yang dicatat: `created`, `updated`, `deleted`, dan `restored`. Baris log ditulis ke channel `audit` (`storage/logs/audit-YYYY-MM-DD.log`, driver `daily`, retensi 90 hari, format JSON) dengan context `user_id`, `id`, dan `changes`.

- Kolom teknis `id`, `created_at`, `updated_at`, dan `deleted_at` tidak ikut dicatat.
- `updated` hanya mencatat kolom yang benar-benar berubah. Saat `restore()`, perubahan hanya pada `deleted_at`, jadi observer berhenti lebih awal dan tidak menulis baris `updated` tambahan.
- `created` dan `restored` memakai `old: null`, `deleted` memakai `new: null`.
- Seeder `ProvinceSeeder`, `CitySeeder`, dan `DistrictSeeder` memakai trait `WithoutModelEvents` sehingga `php artisan migrate:fresh --seed` tidak menghasilkan baris audit.
- Setiap baris membawa `request_id` dari middleware `LogApiRequest`, sama dengan header respons `X-Request-Id`.

Contoh nyata baris log `city.updated` dari test `test_updated_hanya_mencatat_kolom_yang_berubah`:

```json
{"message":"city.updated","context":{"user_id":1,"id":1,"changes":{"name":{"old":"Kabupaten Kulon Progo","new":"Kulon Progo Baru"}}},"level":200,"level_name":"INFO","channel":"testing","datetime":"2026-12-29T17:26:57.112522+00:00","extra":{"request_id":"02d554b6-5a9a-4f07-9df8-917719e475df"}}
```

Field `channel` bernilai `testing` karena baris di atas dihasilkan saat test dijalankan; di lingkungan lokal nilainya `local`.

### Dokumentasi API dengan Scramble

Dokumentasi interaktif tersedia di `/docs/api` setelah `php artisan serve`, dan spesifikasi OpenAPI 3.1 hasil export tersimpan di `api.json` (dibuat dengan `php artisan scramble:export`).

- Seluruh 23 endpoint auth, province, city, dan district terdokumentasi dengan judul dan deskripsi berbahasa Indonesia.
- `POST /api/auth/login` dan `POST /api/auth/refresh` ditandai publik; endpoint lain memakai bearer token (`auth:api`).
- Parameter query `page` terdokumentasi pada lima endpoint daftar: `/api/provinces`, `/api/cities`, `/api/districts`, `/api/provinces/{province}/cities`, dan `/api/cities/{city}/districts`.
- Respons `201` pada ketiga endpoint tambah data, `409` pada hapus province dan city, serta `404` dan `409` pada kedua endpoint restore.
- `config/scramble.php` memuat deskripsi alur autentikasi (login, Bearer token, TTL 60 menit) dan tabel hak akses untuk role `admin`, `operator`, dan `user`.

### Pengujian Otomatis

Test memakai `RefreshDatabase` (SQLite in-memory) dan menyiapkan datanya sendiri, jadi tidak bergantung pada database lokal. Helper `captureLog()` dan `logLines()` ada di `tests/TestCase.php`.

File test baru:

| File | Cakupan |
| :--- | :--- |
| `tests/Feature/AuthTest.php` | login, pesan 401 yang sama untuk email/password salah, endpoint terlindungi, logout |
| `tests/Feature/ProvinceApiTest.php` | baca, 404, 403 untuk user, 201 admin, 422, PUT vs PATCH, soft delete |
| `tests/Feature/CityApiTest.php` | 401 tanpa token, baca dan nested, 403 user, tulis operator/admin, 422, hapus 409 |
| `tests/Feature/DistrictApiTest.php` | 401 tanpa token, baca dan nested, 403 user, tulis operator/admin, 422 |
| `tests/Feature/RestoreTest.php` | 401, 403 user dan operator, restore admin, 404, 409 induk terhapus |
| `tests/Feature/AuditLogTest.php` | baris `created`/`updated`/`deleted`/`restored`, request ditolak, seeder, `request_id` |

Hasil `php artisan test` (77 test, 583 assertion, semua lulus):

```text
{"tool":"pest","result":"passed","tests":77,"passed":77,"assertions":583,"duration_ms":1594}
```

Catatan: output di atas tercetak satu baris JSON karena integrasi Pest di lingkungan ini. Di terminal biasa ringkasannya tampil sebagai `Tests: 77 passed (583 assertions)`.

_Sisipkan screenshot hasil `php artisan test` di sini jika diminta dosen._

