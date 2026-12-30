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

Contoh nyata baris log `city.updated` dari request `PATCH /api/cities/1` ke server lokal dengan database MySQL:

```json
{"message":"city.updated","context":{"user_id":1,"id":1,"changes":{"name":{"old":"Kabupaten Kulon Progo","new":"Kabupaten Kulon Progo Baru"}}},"level":200,"level_name":"INFO","channel":"local","datetime":"2026-12-29T23:26:39.546771+00:00","extra":{"request_id":"9a555995-b4fa-43e6-bf0f-c1edaf0a1af2"}}
```

Baris di atas tercatat di `storage/logs/audit-2026-12-29.log` dengan `"channel":"local"` dan `extra.request_id` sama dengan header `X-Request-Id` pada respons.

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

   PASS  Tests\Feature\AccessControlTest
  ✓ menyiapkan akun admin, operator, dan user dengan kredensial sesuai ketentuan                                 0.24s
  ✓ menampilkan isOperator hanya untuk akun operator                                                             0.02s
  ✓ tidak memasukkan role ke fillable agar tidak bisa diisi massal                                               0.03s
  ✓ mewajibkan token valid di setiap endpoint city, district, dan province                                       0.05s
  ✓ mengizinkan user membaca semua region tetapi menolak semua write dan restore                                 0.06s
  ✓ mengizinkan operator mengelola city dan district tetapi bukan province maupun restore                        0.06s
  ✓ memberi admin akses penuh dan memulihkan city serta district yang terhapus                                   0.03s
  ✓ menolak restore dengan 404 untuk data yang tidak ada maupun yang masih aktif                                 0.03s
  ✓ menolak restore city yang province-nya sudah dihapus                                                         0.02s
  ✓ menolak restore district yang city-nya sudah dihapus                                                         0.02s
  ✓ menjaga aturan tugas 1 dan 2 tetap berlaku untuk admin                                                       0.03s

   PASS  Tests\Feature\AuditLogTest
  ✓ created mencatat message user id dan changes tanpa kolom teknis                                              0.02s
  ✓ updated hanya mencatat kolom yang berubah                                                                    0.02s
  ✓ deleted mencatat new null tanpa kolom teknis                                                                 0.02s
  ✓ restore mencatat tepat satu baris tanpa baris updated                                                        0.02s
  ✓ request ditolak tidak menulis audit log                                                                      0.02s
  ✓ seeder tidak menulis audit log                                                                               0.02s
  ✓ request id ada di baris audit dan sama dengan header                                                         0.01s

   PASS  Tests\Feature\AuthTest
  ✓ login berhasil mengembalikan token                                                                           0.01s
  ✓ email salah dan password salah dibalas sama                                                                  0.01s
  ✓ endpoint terlindungi menolak request tanpa token                                                             0.01s
  ✓ token tidak berlaku setelah logout                                                                           0.02s

   PASS  Tests\Feature\CityApiTest
  ✓ tanpa token endpoint city ditolak 401                                                                        0.02s
  ✓ user bisa melihat daftar city dan city per province                                                          0.01s
  ✓ detail city dan city yang tidak ada 404                                                                      0.01s
  ✓ user biasa tidak boleh menulis city                                                                          0.02s
  ✓ operator dan admin bisa menambah mengubah dan menghapus city                                                 0.02s
  ✓ validasi city gagal dibalas 422                                                                              0.01s
  ✓ hapus city yang masih punya district ditolak 409                                                             0.01s
  ✓ hapus province yang masih punya city ditolak 409                                                             0.01s

   PASS  Tests\Feature\DistrictApiTest
  ✓ tanpa token endpoint district ditolak 401                                                                    0.02s
  ✓ user bisa melihat daftar district dan district per city                                                      0.02s
  ✓ detail district dan district yang tidak ada 404                                                              0.01s
  ✓ user biasa tidak boleh menulis district                                                                      0.01s
  ✓ operator dan admin bisa menambah mengubah dan menghapus district                                             0.02s
  ✓ validasi district gagal dibalas 422                                                                          0.01s

   PASS  Tests\Feature\ProvinceApiTest
  ✓ user bisa melihat daftar province                                                                            0.01s
  ✓ detail yang tidak ada dibalas 404                                                                            0.01s
  ✓ user biasa tidak boleh menambah province                                                                     0.01s
  ✓ admin bisa menambah province                                                                                 0.02s
  ✓ validasi gagal dibalas 422                                                                                   0.01s
  ✓ put wajib lengkap patch boleh sebagian                                                                       0.01s
  ✓ admin bisa menghapus province                                                                                0.01s

   PASS  Tests\Feature\RegionApiTest
  ✓ menampilkan daftar city urut berdasarkan code beserta meta pagination                                        0.02s
  ✓ menampilkan daftar city milik satu province urut berdasarkan code                                            0.02s
  ✓ membalas 404 saat menampilkan city dari province yang tidak ada                                              0.02s
  ✓ menampilkan detail city beserta relasi province-nya                                                          0.02s
  ✓ membalas 404 untuk city yang tidak ada                                                                       0.02s
  ✓ membuat city baru                                                                                            0.02s
  ✓ menolak code city yang duplikat                                                                              0.02s
  ✓ menolak province id yang tidak ada saat membuat city                                                         0.02s
  ✓ menolak province id yang sudah di-soft delete saat membuat city                                              0.02s
  ✓ menolak PUT parsial untuk city                                                                               0.02s
  ✓ memperbarui city dengan payload PUT lengkap                                                                  0.02s
  ✓ mengubah city sebagian dengan PATCH tanpa mengubah code                                                      0.02s
  ✓ melakukan soft delete pada city yang tidak punya district                                                    0.02s
  ✓ menolak hapus city yang masih memiliki district                                                              0.02s
  ✓ menolak hapus province yang masih memiliki city                                                              0.02s
  ✓ menampilkan daftar district urut berdasarkan code beserta meta pagination                                    0.02s
  ✓ menampilkan daftar district milik satu city urut berdasarkan code                                            0.02s
  ✓ membalas 404 saat menampilkan district dari city yang tidak ada                                              0.02s
  ✓ menampilkan detail district beserta relasi city-nya                                                          0.02s
  ✓ membalas 404 untuk district yang tidak ada                                                                   0.03s
  ✓ membuat district baru                                                                                        0.02s
  ✓ menolak code district yang duplikat                                                                          0.02s
  ✓ menolak city id yang tidak ada saat membuat district                                                         0.02s
  ✓ menolak city id yang sudah di-soft delete saat membuat district                                              0.02s
  ✓ menolak PUT parsial untuk district                                                                           0.02s
  ✓ memperbarui district dengan payload PUT lengkap                                                              0.02s
  ✓ mengubah district sebagian dengan PATCH tanpa mengubah code                                                  0.02s
  ✓ melakukan soft delete pada district                                                                          0.02s

   PASS  Tests\Feature\RestoreTest
  ✓ tanpa token restore ditolak 401                                                                              0.02s
  ✓ user dan operator tidak boleh restore                                                                        0.02s
  ✓ admin bisa restore city dan district                                                                         0.01s
  ✓ restore id yang tidak ada dibalas 404                                                                        0.01s
  ✓ restore city dengan province terhapus ditolak 409                                                            0.01s
  ✓ restore district dengan city terhapus ditolak 409                                                            0.01s

  Tests:    77 passed (583 assertions)
  Duration: 2.03s
```

![Hasil php artisan test](docs/test-pass.png)

Tangkapan layar hasil menjalankan `php artisan test` di terminal VS Code pada direktori project `webservice`.

