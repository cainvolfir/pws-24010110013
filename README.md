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
