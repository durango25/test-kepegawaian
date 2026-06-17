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

## Dokumentasi API

Seluruh endpoint API dapat diakses melalui route yang telah disediakan pada file:

```php
routes/api.php
```

dan Collection Postman pada file **"Teknikal Test Kepegawaian.postman_collection.json"**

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

Project ini dibuat untuk tujuan technical test pada Diskominfo DIY Provinsi Jogja.

## Author

**Hanggara Bima Pramesti**

- GitHub: https://github.com/durango
- Email: hanggarabp123@gmail.com
