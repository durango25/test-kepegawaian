# Backend Kepegawaian — PT Maju Jaya Teknologi (Laravel 13)

Backend REST API untuk sistem presensi dan penggajian karyawan yang dibangun menggunakan Laravel 13. Project ini dibuat sebagai bagian dari technical test dan mengimplementasikan kebutuhan yang dijelaskan pada dokumen spesifikasi.

## Fitur

- Autentikasi API
- Manajemen Data Jabatan
- Manajemen Data Karyawan
- Manajemen Data Presensi
- Perhitungan Penggajian
- REST API Endpoint
- Database Seeder
- Form Request Validation

## Teknologi

- PHP 8.4+
- Laravel 13
- MySQL
- Laravel Eloquent ORM

## Struktur yang Diimplementasikan

- Migration
- Model
- Controller
- Form Request
- Services
- API Route
- Seeder

## Setup

### 1. Clone Repository

```bash
git clone https://github.com/durango/test-kepegawaian.git
cd test-kepegawaian
```

### 2. Install Dependency

```bash
composer install
```

### 3. Copy Environment File

```bash
cp .env.example .env
```

### 4. Konfigurasi Database

Sesuaikan konfigurasi database pada file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kepegawaian
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Generate Application Key

```bash
php artisan key:generate
```

### 6. Jalankan Migration dan Seeder

```bash
php artisan migrate --seed
```

### 7. Jalankan Server

```bash
php artisan serve
```

Aplikasi akan berjalan pada:

```
http://localhost:8000 / http://test-kepegawaian.test
```

## Akun Demo

Gunakan akun berikut untuk login dan menguji fitur aplikasi:

**Email** : hanggarabimapramesti@example.com

**Password** : Password123-

### Langkah Login

1. Jalankan aplikasi Laravel.
2. Buka endpoint atau halaman login yang tersedia.
3. Masukkan email dan password di atas.
4. Klik tombol **Login**.
5. Setelah berhasil login, Anda dapat mengakses fitur yang tersedia sesuai hak akses akun.

> **Catatan:** Akun demo ini dibuat untuk kebutuhan pengujian aplikasi. Silakan jalankan `php artisan migrate:fresh --seed` untuk mengembalikan data awal apabila diperlukan.

## Dokumentasi API

Seluruh endpoint REST API yang tersedia dapat dilihat pada file:

```php
routes/api.php
```

Untuk mempermudah pengujian API, repository ini juga menyertakan Collection Postman:

```text
Technical Tes - Backend Kepegawaian - Aptika Kominfo DIY.postman_collection.json
```

Import file collection tersebut ke Postman untuk mencoba seluruh endpoint yang telah disediakan.

## Seeder

Seeder akan membuat data contoh untuk:

- Jabatan
- Pegawai
- Presensi
- User

Jalankan ulang seeder:

```bash
php artisan migrate:fresh --seed
```

## Catatan

Project ini dibuat untuk tujuan Technical Tes - Backend Kepegawaian - Aptika Kominfo DIY .

## Author

**Hanggara Bima Pramesti**

- GitHub: https://github.com/durango
- Email: hanggarabp123@gmail.com
