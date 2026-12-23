# 📦 Panduan Setup & Migrasi Project MyKlinik911

Panduan ini menjelaskan cara memindahkan (migrasi) project MyKlinik911 ke laptop/komputer baru melalui file ZIP, dari nol hingga berjalan tanpa error.

> **Terakhir diperbarui:** 15 Juni 2026

---

## Daftar Isi

1. [Program yang Harus Diinstall](#1-program-yang-harus-diinstall)
2. [Konfigurasi PHP Extensions](#2-konfigurasi-php-extensions)
3. [Menyiapkan File Project](#3-menyiapkan-file-project)
4. [Setup Environment (.env)](#4-setup-environment-env)
5. [Membuat Database MySQL](#5-membuat-database-mysql)
6. [Install Dependencies](#6-install-dependencies)
7. [Generate Application Key](#7-generate-application-key)
8. [Migrasi Database](#8-migrasi-database)
9. [Seeding Data Awal](#9-seeding-data-awal)
10. [Seed Data Wilayah Indonesia](#10-seed-data-wilayah-indonesia)
11. [Storage Link](#11-storage-link)
12. [Build Frontend Assets](#12-build-frontend-assets)
13. [Menjalankan Aplikasi](#13-menjalankan-aplikasi)
14. [Verifikasi Instalasi](#14-verifikasi-instalasi)
15. [Troubleshooting](#15-troubleshooting)
16. [Quick Setup (Copy-Paste)](#16-quick-setup-copy-paste)

---

## 1. Program yang Harus Diinstall

Install program-program di bawah ini **sebelum** melakukan setup project. Pastikan versi yang diinstall sesuai atau lebih baru.

| No | Program | Versi Minimum | Link Download | Keterangan |
|----|---------|---------------|---------------|------------|
| 1 | **Laragon** | 6.0+ | [laragon.org/download](https://laragon.org/download/) | Sudah termasuk PHP, MySQL, Apache. **Cara paling mudah di Windows.** |
| 2 | **PHP** | 8.2 | (sudah termasuk di Laragon) | Jika install manual: [php.net/downloads](https://www.php.net/downloads) |
| 3 | **MySQL** | 5.7+ / 8.0+ | (sudah termasuk di Laragon) | Jika install manual: [dev.mysql.com](https://dev.mysql.com/downloads/installer/) |
| 4 | **Composer** | 2.x | [getcomposer.org](https://getcomposer.org/download/) | PHP dependency manager |
| 5 | **Node.js** | 20.x+ (LTS) | [nodejs.org](https://nodejs.org/) | Pilih versi **LTS**. npm sudah termasuk. |
| 6 | **Git** | 2.x | [git-scm.com](https://git-scm.com/download/win) | Opsional, tapi direkomendasikan |

### ⚡ Rekomendasi: Gunakan Laragon

Laragon adalah cara **tercepat dan termudah** untuk setup environment di Windows karena sudah menyediakan PHP 8.2, MySQL, dan Apache dalam satu paket. Anda hanya perlu menambahkan **Composer** dan **Node.js** secara terpisah.

> **Penting:** Setelah install Laragon, pastikan Laragon berjalan (Start All) agar MySQL aktif.

---

## 2. Konfigurasi PHP Extensions

Laravel 12 membutuhkan beberapa ekstensi PHP yang harus aktif. Jika menggunakan **Laragon**, sebagian besar sudah aktif secara default. Jika install PHP manual, buka file `php.ini` dan pastikan baris-baris berikut **tidak** diawali titik-koma (`;`):

```ini
extension=bcmath
extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=mysqli
extension=openssl
extension=pdo_mysql
extension=zip
```

**Cara menemukan php.ini:**
- Laragon: Klik kanan tray icon Laragon → PHP → `php.ini`
- Manual: Jalankan `php --ini` di terminal untuk melihat lokasinya

**Cara verifikasi ekstensi aktif:**
```powershell
php -m
```
Pastikan semua nama di atas muncul dalam daftar output.

---

## 3. Menyiapkan File Project

### Dari File ZIP
1. Extract file ZIP ke folder tujuan, misalnya:
   ```
   C:\laragon\www\MyKlinik
   ```
   atau
   ```
   C:\Users\NamaAnda\Documents\GitHub\MyKlinik
   ```

2. **Jangan** extract ke dalam folder yang ada spasi atau karakter khusus di path-nya.

### Dari Git (Alternatif)
```powershell
git clone <url-repository> MyKlinik
cd MyKlinik
```

### File yang Harus Ada Setelah Extract

Pastikan file & folder berikut ada di dalam folder project:

```
MyKlinik/
├── app/
├── bootstrap/
├── config/
├── database/
├── public/
├── resources/
├── routes/
├── storage/
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── vite.config.js
├── artisan
└── .env.example      ← Wajib ada!
```

> **Catatan:** Folder `vendor/`, `node_modules/`, dan `public/build/` **tidak perlu** ada di dalam ZIP karena akan di-generate ulang pada langkah install dependencies.

---

## 4. Setup Environment (.env)

File `.env` berisi konfigurasi lokal yang **berbeda di setiap komputer**. File ini tidak boleh dimasukkan ke dalam ZIP/Git.

### Langkah-langkah:

1. **Salin** file `.env.example` menjadi `.env`:
   ```powershell
   copy .env.example .env
   ```

2. **Buka** file `.env` dengan text editor (Notepad, VS Code, dll.)

3. **Edit** bagian-bagian berikut sesuai konfigurasi laptop baru:

```env
# ============================================
# WAJIB DIEDIT — Konfigurasi Database
# ============================================
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=myklinik911
DB_USERNAME=root
DB_PASSWORD=

# Catatan:
# - DB_DATABASE : nama database yang akan dibuat di Langkah 5
# - DB_USERNAME : default Laragon adalah "root"
# - DB_PASSWORD : default Laragon adalah kosong (tidak ada password)
# - Jika MySQL Anda menggunakan password, isi DB_PASSWORD sesuai password Anda
```

```env
# ============================================
# OPSIONAL — Konfigurasi Email (SMTP)
# ============================================
# Gunakan pengaturan ini jika ingin mengirim email sungguhan:
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=emailanda@gmail.com
MAIL_PASSWORD=app-password-gmail-anda
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=emailanda@gmail.com
MAIL_FROM_NAME="${APP_NAME}"

# Atau gunakan "log" jika hanya ingin testing tanpa kirim email sungguhan:
# MAIL_MAILER=log
```

4. **Simpan** file `.env`.

> **Penting:** Bagian `APP_KEY=` biarkan kosong dulu. Key akan di-generate otomatis pada Langkah 7.

---

## 5. Membuat Database MySQL

Database harus dibuat **sebelum** menjalankan migrasi.

### Opsi A: Menggunakan Laragon (GUI)

1. Pastikan Laragon sudah **Start All**
2. Klik kanan tray icon Laragon → **MySQL** → **HeidiSQL** (atau phpMyAdmin)
3. Buat database baru dengan nama: `myklinik911`
4. Pastikan charset: `utf8mb4` dan collation: `utf8mb4_unicode_ci`

### Opsi B: Menggunakan Terminal MySQL

```powershell
mysql -u root -p
```
Jika Laragon tanpa password, langsung tekan Enter saat diminta password.

Lalu jalankan:
```sql
CREATE DATABASE myklinik911 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

### Opsi C: Menggunakan phpMyAdmin

1. Buka browser → `http://localhost/phpmyadmin`
2. Klik tab **Databases**
3. Isi nama: `myklinik911`, pilih collation: `utf8mb4_unicode_ci`
4. Klik **Create**

---

## 6. Install Dependencies

Buka **terminal** (Command Prompt, PowerShell, atau Terminal di VS Code) di folder project.

### 6a. Install PHP Dependencies (Composer)
```powershell
composer install
```
Proses ini akan membuat folder `vendor/` dan menginstall semua paket PHP yang dibutuhkan.

> **Jika ada error `proc_open`:** Buka `php.ini`, cari `disable_functions`, hapus `proc_open` dari daftarnya.

### 6b. Install Node.js Dependencies (npm)
```powershell
npm install
```
Proses ini akan membuat folder `node_modules/` dan menginstall semua paket frontend (Tailwind CSS v4, Vite, dll).

---

## 7. Generate Application Key

Laravel membutuhkan application key untuk enkripsi. Jalankan:

```powershell
php artisan key:generate
```

Perintah ini otomatis mengisi `APP_KEY=` di file `.env`. **Jangan edit manual.**

---

## 8. Migrasi Database

Perintah ini akan membuat semua tabel yang dibutuhkan di database `myklinik911`:

```powershell
php artisan migrate
```

Ketika muncul pertanyaan:
```
Would you like to create it? (yes/no)
```
Ketik `yes` lalu Enter. (Ini hanya muncul jika database belum dibuat di Langkah 5.)

**Output yang diharapkan:**
```
Migrating: 2016_08_03_072729_create_provinces_table
Migrated:  2016_08_03_072729_create_provinces_table
Migrating: 2024_01_01_000001_create_doctors_table
...
(dst total 31 migrasi)
```

> **Jika error `SQLSTATE[HY000] [2002] No connection could be made`:**
> MySQL belum berjalan. Pastikan Laragon sudah **Start All** atau MySQL service sudah aktif.

> **Jika error `SQLSTATE[HY000] [1045] Access denied`:**
> Periksa kembali `DB_USERNAME` dan `DB_PASSWORD` di file `.env`.

---

## 9. Seeding Data Awal

Perintah ini mengisi database dengan data demo (akun admin, dokter, jadwal, review):

```powershell
php artisan db:seed
```

**Data yang akan dibuat:**

| Data | Keterangan |
|------|------------|
| Admin | Email: `admin@myklinik911.com`, Password: `admin123` |
| Demo Pasien 1 | Email: `siti@example.com`, Password: `password` |
| Demo Pasien 2 | Email: `budi@example.com`, Password: `password` |
| Demo Pasien 3 | Email: `rina@example.com`, Password: `password` |
| 7 Dokter | dr. Ahmad Fauzi (Umum), dr. Siti Rahmawati (Umum), dr. Budi Santoso Sp.A, dll. |
| Jadwal | Senin–Jumat, 08:00–12:00, maks 20 pasien per shift |
| 5 Review | Review demo untuk klinik dan dokter |

---

## 10. Seed Data Wilayah Indonesia

Data wilayah (provinsi, kota, kecamatan, kelurahan) dibutuhkan untuk form alamat pasien. Proses ini memakan waktu **3–10 menit** karena mengimpor ribuan data:

```powershell
php artisan laravolt:indonesia:seed
```

**Output yang diharapkan:**
```
Seeding provinces...
Seeding cities...
Seeding districts...
Seeding villages...
```

> **Jangan tutup terminal** sampai proses selesai.

> **Jika error `Command not found`:** Jalankan terlebih dahulu:
> ```powershell
> composer require laravolt/indonesia
> php artisan vendor:publish --provider="Laravolt\Indonesia\ServiceProvider"
> php artisan laravolt:indonesia:seed
> ```

---

## 11. Storage Link

Laravel membutuhkan symlink dari `public/storage` ke `storage/app/public` agar file upload (foto dokter, dll) bisa diakses dari browser:

```powershell
php artisan storage:link
```

**Output yang diharapkan:**
```
The [public/storage] link has been connected to [storage/app/public].
```

---

## 12. Build Frontend Assets

Compile Tailwind CSS dan JavaScript menggunakan Vite:

```powershell
npm run build
```

**Output yang diharapkan:**
```
vite v7.x.x building for production...
✓ xx modules transformed.
public/build/manifest.json
public/build/assets/app-xxxxx.css
public/build/assets/app-xxxxx.js
✓ built in x.xxs
```

Perintah ini membuat folder `public/build/` yang berisi file CSS dan JS final.

---

## 13. Menjalankan Aplikasi

### Opsi A: Mode Development (Rekomendasi untuk development)
```powershell
composer run dev
```
Perintah ini menjalankan **3 proses sekaligus**:
- `php artisan serve` — Server Laravel di `http://localhost:8000`
- `php artisan queue:listen` — Worker untuk antrian email/notifikasi
- `npm run dev` — Vite dev server untuk hot-reload CSS/JS

### Opsi B: Mode Manual (jika Opsi A error)
Buka **3 terminal terpisah** dan jalankan masing-masing:

**Terminal 1 — Laravel Server:**
```powershell
php artisan serve
```

**Terminal 2 — Queue Worker:**
```powershell
php artisan queue:listen --tries=1
```

**Terminal 3 — Vite Dev Server:**
```powershell
npm run dev
```

### Opsi C: Mode Production (tanpa hot-reload)
Jika sudah menjalankan `npm run build` (Langkah 12), cukup jalankan:
```powershell
php artisan serve
```

---

## 14. Verifikasi Instalasi

Buka browser dan cek halaman-halaman berikut:

| No | URL | Yang Harus Muncul |
|----|-----|--------------------|
| 1 | `http://localhost:8000` | Halaman beranda MyKlinik911 |
| 2 | `http://localhost:8000/status-dokter` | Daftar 7 dokter dengan status "Tersedia" |
| 3 | `http://localhost:8000/admin/login` | Form login admin |
| 4 | Login admin: `admin@myklinik911.com` / `admin123` | Dashboard admin |
| 5 | `http://localhost:8000/login` | Form login pasien |

> **Jika halaman kosong/error 500:** Jalankan `php artisan config:clear && php artisan cache:clear`

> **Jika CSS tidak tampil:** Pastikan sudah menjalankan `npm run build` atau `npm run dev`

---

## 15. Troubleshooting

### Error: "Vite manifest not found"
```powershell
npm run build
```
Atau jika sedang development, jalankan `npm run dev` di terminal terpisah.

### Error: "SQLSTATE[42S02]: Base table or view not found"
Migrasi belum dijalankan:
```powershell
php artisan migrate
```

### Error: "The stream or file storage/logs/laravel.log could not be opened"
Folder `storage` tidak punya permission yang benar:
```powershell
# Di Windows, biasanya cukup jalankan:
php artisan storage:link
```

### Error: "Class not found" atau "Autoload error"
```powershell
composer dump-autoload
```

### Error: "npm ERR! code ENOENT"
Node.js belum terinstall atau `package-lock.json` corrupt:
```powershell
# Hapus folder node_modules lalu install ulang:
Remove-Item -Recurse -Force node_modules
npm install
```

### Cara Reset Database (Mulai dari Awal)
```powershell
php artisan migrate:fresh --seed
php artisan laravolt:indonesia:seed
```
> **Peringatan:** Perintah di atas akan **menghapus semua data** di database dan membuat ulang dari awal.

---

## 16. Quick Setup (Copy-Paste)

Jika semua program sudah terinstall dan MySQL sudah berjalan, copy-paste **seluruh blok** perintah di bawah ini ke terminal:

```powershell
# 1. Salin environment
copy .env.example .env

# 2. Install PHP dependencies
composer install

# 3. Install Node.js dependencies
npm install

# 4. Generate application key
php artisan key:generate

# 5. Migrasi database (pastikan database "myklinik911" sudah dibuat)
php artisan migrate

# 6. Seed data awal (admin, dokter, jadwal)
php artisan db:seed

# 7. Seed data wilayah Indonesia (tunggu 3-10 menit)
php artisan laravolt:indonesia:seed

# 8. Buat symlink storage
php artisan storage:link

# 9. Build frontend
npm run build

# 10. Jalankan server
php artisan serve
```

> **Sebelum menjalankan blok di atas**, pastikan:
> 1. Terminal sudah di folder project (`cd C:\path\ke\MyKlinik`)
> 2. MySQL sudah berjalan (Laragon → Start All)
> 3. Database `myklinik911` sudah dibuat (lihat Langkah 5)
> 4. Edit file `.env` setelah langkah 1 jika `DB_PASSWORD` Anda bukan kosong

Setelah server berjalan, buka `http://localhost:8000` di browser. ✅

---

*Panduan ini dibuat khusus untuk project MyKlinik911 — Laravel 12 + Tailwind CSS v4 + MySQL.*
