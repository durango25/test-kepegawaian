## **TOPIK: Perusahaan “PT Maju Jaya Teknologi”**

PT Maju Jaya Teknologi adalah perusahaan yang bergerak di bidang software development. Perusahaan memiliki beberapa karyawan dengan latar belakang gelar pendidikan berbeda, seperti:

- **S2** (Magister)

- **S1** (Sarjana)

- **D3** (Diploma)

Perusahaan akan membuat aplikasi dengan fitur sebagai berikut :

- Menyimpan data pegawai & jabatan

- Menyimpan presensi harian (masuk & pulang)

- Menghitung lembur dari jam pulang

- Menghitung potongan dari keterlambatan & ketidakhadiran

- Menghasilkan rekap gaji bulanan

## **1. STRUKTUR DATABASE**

## **1. Tabel jabatan**

Berisi daftar jabatan dan gaji pokoknya.

| **kolom**    | **tipe**      | **keterangan**       |
| ------------ | ------------- | -------------------- |
| id_jabatan   | INT PK        | ID jabatan           |
| nama_jabatan | VARCHAR(100)  | Nama jabatan         |
| gaji_pokok   | DECIMAL(12,2) | Gaji pokok per bulan |

## **Contoh data :**

| **id_jabatan** | **nama_jabatan**  | **gaji_pokok** |
| -------------- | ----------------- | -------------- |
| 1              | Staff IT          | 3,000,000      |
| 2              | Programmer        | 4,000,000      |
| 3              | Senior Programmer | 6,000,000      |
| 4              | Manager IT        | 8,000,000      |

## **2. Tabel pegawai**

Berisi identitas pegawai.

| **kolom**         | **tipe**     | **tipe**       | **keterangan**                  | **keterangan** | **keterangan** |
| ----------------- | ------------ | -------------- | ------------------------------- | -------------- | -------------- |
| id_pegawai        | INT PK       |                | ID pegawai                      |                |                |
| nama              | VARCHAR(150) |                | Nama lengkap                    |                |                |
| gelar             | VARCHAR(20)  |                | Gelar pendidikan (SMA/D3/S1/S2) |                |                |
| id_jabatan        | INT FK       |                | Relasi ke tabel jabatan         |                |                |
| **Contoh data :** |              |                |                                 |                |                |
| **id_pegawai**    |              | **nama**       |                                 | **gelar**      | **id_jabatan** |
| 1                 |              | Andi Pratama   |                                 | S1             | 2              |
| 2                 |              | Budi Hartono   |                                 | D3             | 1              |
| 3                 |              | Clara Wijaya   |                                 | S2             | 3              |
| 4                 |              | Dian Novita    |                                 | S1             | 4              |
| 5                 |              | Taufik Hidayat |                                 | D3             | 1              |

## **3. Tabel presensi**

## **Presensi per hari per pegawai**

Berisi jam masuk, jam keluar, keterlambatan, lembur, serta status hadir.

| **kolom**        | **tipe**             | **keterangan**     |
| ---------------- | -------------------- | ------------------ |
| id_presensi      | INT PK               |                    |
| id_pegawai       | INT FK               |                    |
| tanggal          | DATE                 |                    |
| status_hadir     | ENUM('hadir','alpa') |                    |
| jam_masuk        | TIME                 | null jika alpa     |
| jam_keluar       | TIME                 | null jika alpa     |
| jam_masuk_normal | TIME                 | default '09:00:00' |

| jam_keluar_normal | TIME | default '17:00:00' |
| ----------------- | ---- | ------------------ |
| terlambat_menit   | INT  |                    |
| lembur_menit      | INT  |                    |

## **Potongan:**

- **Tidak hadir** : potong Rp **100.000** per hari

- **Terlambat** : potong **Rp 2.000 per menit**

## **Perhitungan Lembur:**

- **Lembur per menit = Rp 1.000**

## **Contoh Data :**

| **id_presensi** | **id_pegawai** | **tanggal** | **status_hadi**<br>**r** | **jam_masu**<br>**k** | **jam_kelu**<br>**ar** | **jam_masuk**<br>**\_normal** | **jam_kelua**<br>**r_normal** | **terlambat**<br>**\_menit** | **lembur**<br>**\_menit** |
| --------------- | -------------- | ----------- | ------------------------ | --------------------- | ---------------------- | ----------------------------- | ----------------------------- | ---------------------------- | ------------------------- |
| 1               | 1              | 2025-01-02  | hadir                    | 09:05:00              | 17:30:00               | 09:00:00                      | 17:00:00                      | 5                            | 30                        |
| 2               | 1              | 2025-01-03  | hadir                    | 09:00:00              | 16:50:00               | 09:00:00                      | 17:00:00                      | 0                            | 0                         |
| 3               | 1              | 2025-01-04  | hadir                    | 09:20:00              | 18:00:00               | 09:00:00                      | 17:00:00                      | 20                           | 60                        |
| 4               | 1              | 2025-01-05  | alpa                     | NULL                  | NULL                   | 09:00:00                      | 17:00:00                      | 0                            | 0                         |
| 5               | 1              | 2025-01-06  | hadir                    | 08:50:00              | 17:15:00               | 09:00:00                      | 17:00:00                      | 0                            | 15                        |
| 6               | 2              | 2025-01-02  | hadir                    | 09:00:00              | 17:00:00               | 09:00:00                      | 17:00:00                      | 0                            | 0                         |
| 7               | 2              | 2025-01-03  | hadir                    | 09:10:00              | 17:05:00               | 09:00:00                      | 17:00:00                      | 10                           | 5                         |
| 8               | 2              | 2025-01-04  | hadir                    | 09:00:00              | 17:00:00               | 09:00:00                      | 17:00:00                      | 0                            | 0                         |
| 9               | 2              | 2025-01-05  | hadir                    | 09:30:00              | 17:10:00               | 09:00:00                      | 17:00:00                      | 30                           | 10                        |

| 10  | 2   | 2025-01-06 | hadir | 08:55:00 | 16:55:00 | 09:00:00 | 17:00:00 | 0   | 0   |
| --- | --- | ---------- | ----- | -------- | -------- | -------- | -------- | --- | --- |
| 11  | 3   | 2025-01-02 | hadir | 09:00:00 | 19:00:00 | 09:00:00 | 17:00:00 | 0   | 120 |
| 12  | 3   | 2025-01-03 | hadir | 09:40:00 | 17:20:00 | 09:00:00 | 17:00:00 | 40  | 20  |
| 13  | 3   | 2025-01-04 | alpa  | NULL     | NULL     | 09:00:00 | 17:00:00 | 0   | 0   |
| 14  | 3   | 2025-01-05 | hadir | 08:55:00 | 17:10:00 | 09:00:00 | 17:00:00 | 0   | 10  |
| 15  | 4   | 2025-01-02 | hadir | 08:45:00 | 17:30:00 | 09:00:00 | 17:00:00 | 0   | 30  |
| 16  | 4   | 2025-01-03 | hadir | 08:50:00 | 17:00:00 | 09:00:00 | 17:00:00 | 0   | 0   |
| 17  | 4   | 2025-01-04 | hadir | 08:40:00 | 18:00:00 | 09:00:00 | 17:00:00 | 0   | 60  |
| 18  | 4   | 2025-01-05 | hadir | 08:55:00 | 16:50:00 | 09:00:00 | 17:00:00 | 0   | 0   |
| 19  | 5   | 2025-01-02 | hadir | 09:30:00 | 17:05:00 | 09:00:00 | 17:00:00 | 30  | 5   |
| 20  | 5   | 2025-01-03 | hadir | 10:00:00 | 17:00:00 | 09:00:00 | 17:00:00 | 60  | 0   |

|     |     |     |            |       |          |          |          |          |     |     |     |
| --- | --- | --- | ---------- | ----- | -------- | -------- | -------- | -------- | --- | --- | --- |
|     | 21  | 5   | 2025-01-04 | hadir | 09:50:00 | 18:00:00 | 09:00:00 | 17:00:00 | 50  | 60  |     |
|     | 22  | 5   | 2025-01-05 | alpa  | NULL     | NULL     | 09:00:00 | 17:00:00 | 0   | 0   |     |
|     | 23  | 5   | 2025-01-06 | hadir | 09:45:00 | 17:10:00 | 09:00:00 | 17:00:00 | 45  | 10  |     |
|     |     |     |            |       |          |          |          |          |     |     |     |

## **2. SOAL TEST PROGRAMMER**

## **Soal 1 – Sorting Pegawai Berdasarkan Gelar Pendidikan ( Query )**

Buatlah Query / Perintah untuk mengurutkan data pegawai berdasarkan gelar dari rendah → tinggi:

Urutan resmi:

D3 < S1 < S2

## **Soal 2 – Hitung Total Potongan Presensi Pegawai ( Query )**

Buatlah Query / Perintah untuk menghitung potongan bulanan:

Potongan Alpa = count(alpa) _ 100000 Potongan Terlambat = sum(terlambat_menit) _ 2000 Total Potongan = Potongan Alpa + Potongan Terlambat

## **Soal 3 – Hitung Total Lembur Pegawai ( Query )**

Buatlah Query / Perintah untuk dari tabel presensi (kolom lembur_menit):

Total Lembur = sum(lembur_menit) \* 1000

## **Soal 4 – Hitung Gaji Bersih Pegawai ( Query )**

Buatlah Query / Perintah untuk menghitung gaji bersih :

Gaji Bersih = gaji_pokok - total_potongan + total_lembur

Gabungkan:

- gaji_pokok (jabatan)

- potongan

- lembur

Buat query SQL menghasilkan:

- | Pegawai | Jabatan | Gaji Pokok | Total Potongan | Total Lembur | Gaji Bersih |

## **Soal 5 – Buat Aplikasi Fitur Crud untuk tabel “jabatan” , “pegawai”, “presensi”**

Buat aplikasi crud yang memiliki 2 akses login administrator maupun user biasa. Dengan ketentuan sebagai berikut :

- a. Jika login pegawai yang memiliki role sebagai admin menampilkan data keseluruhan pegawai termasuk dengan data master, presensi dan dashboard umum ( keseluruhan pegawai ).

- b. Jika login pegawai yang memiliki role sebagai user menampilkan data sesuai dengan pegawai yang melakukan login dan dashboard untuk pegawai.

- c. Buat API untuk backend jabatan, pegawai dan presensi, yang minimal berisi
    - i. POST /{pegawai | jabatan | presensi} : Untuk insert

    - ii. GET /{pegawai | jabatan | presensi} : untuk get All

    - iii. GET /{pegawai | jabatan | presensi}/{id} : untuk get detail 1 item

    - iv. PUT /{pegawai | jabatan | presensi}/{id} : untuk update 1 item

    - v. DELETE /{pegawai | jabatan | presensi}/{id} : untuk delete 1 item

    - vi. GET /pegawai/{id}/gaji?bulan=MM&tahun=YYYY → rekap gaji

## **Soal 7 – Buat Dashboard Web**

Menampilkan:

- Jumlah pegawai

- Total lembur bulan ini

- Total potongan bulan ini

- Rekap tabel gaji bulanan

## **Soal 8 – Buat Cetak / Ekspor Laporan**

Menampilkan:

- Jumlah pegawai

- Total lembur bulan ini

- Total potongan bulan ini

- Rekap tabel gaji bulanan

## **Ketentuan Pengerjaan**

Berdasarkan soal diatas dapat dikerjakan dengan ketentuan sebagai berikut :

1. Bebas menggunakan Database yg dikuasai

2. Bebas menggunakan framework yg dikuasai

3. Hasil pekerjaan diupload pada github pada masing - masing akun peserta

4. Penggunaan Docker mempunyai nilai plus
