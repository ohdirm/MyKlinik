# 🔐 Panduan Admin MyKlinik911

Panduan lengkap untuk memahami dan menggunakan panel admin MyKlinik911, termasuk perbedaan level akses **Super Admin** dan **Admin Staff**.

> **Terakhir diperbarui:** 15 Juni 2026

---

## Daftar Isi

1. [Memahami 2 Level Admin](#1-memahami-2-level-admin)
2. [Akun Default Setelah Seeding](#2-akun-default-setelah-seeding)
3. [Cara Login ke Dashboard Admin](#3-cara-login-ke-dashboard-admin)
4. [Membuat Akun Admin Staff Baru](#4-membuat-akun-admin-staff-baru)
5. [Perbedaan Menu Sidebar](#5-perbedaan-menu-sidebar)
6. [Panduan Fitur: Menu Utama](#6-panduan-fitur-menu-utama)
7. [Panduan Fitur: Manajemen Klinik](#7-panduan-fitur-manajemen-klinik)
8. [Panduan Fitur: Super Admin Only](#8-panduan-fitur-super-admin-only)
9. [Mengubah Role Admin via Database](#9-mengubah-role-admin-via-database)
10. [FAQ & Troubleshooting](#10-faq--troubleshooting)

---

## 1. Memahami 2 Level Admin

Sistem MyKlinik911 memiliki **2 level akses admin** yang berbeda:

| Aspek | 🟣 Super Admin | 🔵 Admin Staff |
|-------|----------------|----------------|
| **Role di database** | `super_admin` | `admin` |
| **Label di header** | "Super Admin" | "Admin Staff" |
| **Kelola Booking** | ✅ | ✅ |
| **Arsip Booking** | ✅ | ✅ |
| **Moderasi Review** | ✅ | ✅ |
| **Status Dokter** | ✅ | ✅ |
| **Daftar Dokter** | ✅ | ✅ |
| **Spesialisasi** | ✅ | ✅ |
| **Jadwal Dokter** | ✅ | ✅ |
| **Kelola Staff** | ✅ | ❌ **Tidak bisa akses** |
| **Log Aktivitas** | ✅ | ❌ **Tidak bisa akses** |
| **Tambah/Hapus Staff** | ✅ | ❌ |

> **Kesimpulan:** Super Admin bisa melakukan **semua hal** yang bisa dilakukan Admin Staff, **ditambah** kemampuan mengelola akun staff lain dan melihat log aktivitas seluruh sistem.

---

## 2. Akun Default Setelah Seeding

Setelah menjalankan `php artisan db:seed`, sistem otomatis membuat satu akun Super Admin:

| Field | Nilai |
|-------|-------|
| **Nama** | Administrator |
| **Email** | `admin@myklinik911.com` |
| **Password** | `admin123` |
| **Role** | `super_admin` |

> ⚠️ **Penting:** Segera ganti password default setelah login pertama kali melalui menu **Kelola Staff → Edit** pada akun Anda.

---

## 3. Cara Login ke Dashboard Admin

Admin memiliki **halaman login terpisah** dari pasien.

### Langkah-langkah:

1. Buka browser, akses:
   ```
   http://localhost:8000/admin/login
   ```

2. Masukkan email dan password admin.

3. Klik **Login**.

4. Anda akan diarahkan ke halaman **Dashboard Admin**.

### Yang Perlu Diketahui:

- URL login admin: `/admin/login` — **berbeda** dari login pasien (`/login`).
- Jika Anda mencoba login ke `/login` (login pasien) menggunakan akun admin, sistem akan **menolak** dengan pesan: _"Gunakan halaman login admin untuk masuk sebagai admin."_
- Sebaliknya, jika pasien mencoba login ke `/admin/login`, sistem akan menolak dengan pesan: _"Akun Anda tidak memiliki akses admin."_

---

## 4. Membuat Akun Admin Staff Baru

Hanya **Super Admin** yang bisa membuat akun admin staff. Menu ini **tidak akan muncul** di sidebar jika Anda login sebagai Admin Staff.

### Langkah-langkah:

1. Login sebagai **Super Admin**.
2. Di sidebar, klik menu **Kelola Staff** (ada di bagian "Manajemen Klinik").
3. Klik tombol **Tambah Staff Baru**.
4. Isi formulir:
   - **Nama** — Nama lengkap staff
   - **Email** — Email unik (dipakai untuk login)
   - **Password** — Minimal 8 karakter
   - **Konfirmasi Password** — Ulangi password yang sama
5. Klik **Simpan**.

Staff baru akan langsung bisa login via `/admin/login` dengan role `admin` (Admin Staff). Email otomatis terverifikasi.

### Aturan Keamanan Kelola Staff:

| Aksi | Boleh? | Keterangan |
|------|--------|------------|
| Super Admin membuat staff baru | ✅ | Role otomatis `admin` |
| Super Admin mengedit staff | ✅ | Bisa ubah nama, email, password |
| Super Admin mengedit diri sendiri | ✅ | Bisa ubah data diri sendiri |
| Super Admin mengedit Super Admin lain | ❌ | Diblokir oleh sistem |
| Super Admin menghapus staff | ✅ | Staff dengan role `admin` bisa dihapus |
| Super Admin menghapus diri sendiri | ❌ | Dicegah oleh sistem |
| Super Admin menghapus Super Admin lain | ❌ | Akun Super Admin tidak bisa dihapus |
| Admin Staff mengakses Kelola Staff | ❌ | Error 403 (Forbidden) |

---

## 5. Perbedaan Menu Sidebar

### Login sebagai Super Admin — Sidebar menampilkan:

```
📋 MENU UTAMA
├── Dashboard
├── Kelola Booking
├── Arsip Booking
└── Moderasi Review

🏥 MANAJEMEN KLINIK
├── Status Dokter
├── Daftar Dokter
├── Spesialisasi
├── Jadwal Dokter
├── Kelola Staff         ← 🟣 Hanya Super Admin
└── Log Aktivitas        ← 🟣 Hanya Super Admin
```

### Login sebagai Admin Staff — Sidebar menampilkan:

```
📋 MENU UTAMA
├── Dashboard
├── Kelola Booking
├── Arsip Booking
└── Moderasi Review

🏥 MANAJEMEN KLINIK
├── Status Dokter
├── Daftar Dokter
├── Spesialisasi
└── Jadwal Dokter
```

> **Catatan:** Menu "Kelola Staff" dan "Log Aktivitas" **otomatis disembunyikan** dari sidebar ketika login sebagai Admin Staff.

---

## 6. Panduan Fitur: Menu Utama

Fitur-fitur ini bisa diakses oleh **kedua level admin**.

### 6a. Dashboard
- **URL:** `/admin/dashboard`
- Menampilkan ringkasan statistik: total booking hari ini, jumlah pasien pending, jumlah dokter aktif.
- Tombol **Reset Harian** tersedia untuk mereset data statistik harian.

### 6b. Kelola Booking
- **URL:** `/admin/bookings`
- Menampilkan seluruh daftar booking pasien dengan filter: tanggal, dokter, dan status.
- **Aksi yang tersedia:**

| Tombol | Fungsi | Transisi Status |
|--------|--------|-----------------|
| **Konfirmasi** | Menerima booking pasien | PENDING → CONFIRMED |
| **Tolak** | Menolak booking (wajib isi alasan, min. 10 karakter) | PENDING → REJECTED |
| **Periksa** | Memulai pemeriksaan pasien | CONFIRMED → EXAMINING |
| **Selesai** | Mengakhiri pemeriksaan | EXAMINING → DONE |

- **Walk-in:** Klik **Tambah Pasien** untuk mendaftarkan pasien yang datang langsung ke klinik (tanpa akun). Status otomatis CONFIRMED.

### 6c. Arsip Booking
- **URL:** `/admin/archive`
- Menampilkan riwayat booking yang sudah selesai (DONE), dibatalkan (CANCELLED), atau ditolak (REJECTED).
- Admin bisa menghapus arsip lama jika diperlukan.

### 6d. Moderasi Review
- **URL:** `/admin/reviews`
- Menampilkan ulasan dari pasien yang perlu dimoderasi.
- Admin bisa menyetujui, mengedit, atau menghapus review yang tidak sesuai.

---

## 7. Panduan Fitur: Manajemen Klinik

Fitur-fitur ini juga bisa diakses oleh **kedua level admin**.

### 7a. Status Dokter
- **URL:** `/admin/doctor-status`
- Melihat dan mengubah status ketersediaan dokter secara manual.
- Status tersedia: **AVAILABLE** (Tersedia), **IN_EXAMINATION** (Sedang Melayani).

> **Catatan:** Status dokter **otomatis berubah** ketika admin menggunakan tombol "Periksa" dan "Selesai" di halaman Kelola Booking. Pengubahan manual biasanya hanya diperlukan untuk koreksi.

### 7b. Daftar Dokter (CRUD)
- **URL:** `/admin/doctors`
- Menampilkan, menambah, mengedit, dan menghapus data dokter.
- Saat menambah dokter: isi nama, spesialisasi, bio, dan upload foto profil (maks. 10MB).
- Aktifkan/nonaktifkan dokter dengan toggle **is_active**.

### 7c. Spesialisasi
- **URL:** `/admin/specializations`
- Mengelola daftar spesialisasi dokter (Umum, Spesialis Anak, THT, dll).
- Setiap spesialisasi memiliki **keywords** yang digunakan oleh fitur AI untuk merekomendasikan dokter berdasarkan keluhan pasien.

### 7d. Jadwal Dokter
- **URL:** `/admin/schedules`
- Menambah dan mengatur jadwal praktik dokter per hari.
- Setiap jadwal memiliki: Dokter, Hari (Senin–Minggu), Jam Mulai, Jam Selesai, dan **Kuota Pasien Maksimal**.

---

## 8. Panduan Fitur: Super Admin Only

Fitur-fitur ini **hanya** bisa diakses oleh Super Admin. Admin Staff yang mencoba mengakses halaman ini akan mendapatkan **Error 403 (Forbidden)**.

### 8a. Kelola Staff
- **URL:** `/admin/staff`
- Melihat daftar seluruh akun admin (Super Admin & Admin Staff).
- Menambah akun staff baru, mengedit data, atau menghapus akun.
- Lihat [Bagian 4](#4-membuat-akun-admin-staff-baru) untuk detail lengkap.

### 8b. Log Aktivitas
- **URL:** `/admin/activity-logs`
- Menampilkan log audit seluruh aktivitas admin di sistem.
- Setiap log mencatat: **Siapa** (Super Admin / Staff), **Apa** yang dilakukan, dan **Kapan**.
- Contoh log yang dicatat:
  - Konfirmasi/Tolak booking
  - Mulai/Selesai pemeriksaan
  - Tambah/Edit/Hapus staff
  - Pendaftaran pasien walk-in

---

## 9. Mengubah Role Admin via Database

Jika Anda perlu mengubah role admin secara langsung (misalnya upgrade Admin Staff ke Super Admin), gunakan **salah satu** cara berikut:

### Opsi A: Via Artisan Tinker

```powershell
php artisan tinker --execute "App\Models\User::where('email', 'admin@myklinik911.com')->update(['role' => 'super_admin']);"
```

### Opsi B: Via MySQL / HeidiSQL / phpMyAdmin

```sql
UPDATE users SET role = 'super_admin' WHERE email = 'admin@myklinik911.com';
```

### Opsi C: Reset Seluruh Database (Hati-hati!)

Jika ingin memulai dari awal dengan akun Super Admin yang benar:

```powershell
php artisan migrate:fresh --seed
php artisan laravolt:indonesia:seed
```

> ⚠️ **Peringatan:** Perintah ini akan **menghapus seluruh data** (booking, pasien, review, dll.) dan membuat ulang dari awal.

### Daftar Role yang Valid:

| Nilai Role | Keterangan |
|------------|------------|
| `super_admin` | Akses penuh ke semua fitur admin |
| `admin` | Akses terbatas (tanpa Kelola Staff & Log Aktivitas) |
| `doctor` | Role untuk akun dokter (jika diimplementasikan) |
| `patient` | Role untuk akun pasien |

---

## 10. FAQ & Troubleshooting

### ❓ "Saya login admin tapi tidak melihat menu Kelola Staff"
**Penyebab:** Akun Anda memiliki role `admin` (Admin Staff), bukan `super_admin`.
**Solusi:** Minta Super Admin untuk mengubah role Anda, atau ubah manual via database (lihat [Bagian 9](#9-mengubah-role-admin-via-database)).

### ❓ "Error 403 saat mengakses /admin/staff"
**Penyebab:** Anda login sebagai Admin Staff, bukan Super Admin. Fitur ini eksklusif untuk Super Admin.
**Solusi:** Login menggunakan akun Super Admin.

### ❓ "Setelah seeding, akun admin tidak bisa mengakses Kelola Staff"
**Penyebab:** Terdapat versi lama dari seeder yang membuat admin dengan role `admin` alih-alih `super_admin`.
**Solusi:** Jalankan perintah berikut untuk memperbaikinya:
```powershell
php artisan tinker --execute "App\Models\User::where('email', 'admin@myklinik911.com')->update(['role' => 'super_admin']);"
```
Atau reset database:
```powershell
php artisan migrate:fresh --seed
```

### ❓ "Bagaimana cara menambahkan Super Admin baru?"
Saat ini, menu Kelola Staff hanya bisa membuat akun dengan role `admin`. Untuk membuat Super Admin tambahan, lakukan via database:
```sql
-- Setelah membuat staff via menu Kelola Staff, upgrade via SQL:
UPDATE users SET role = 'super_admin' WHERE email = 'email-staff-baru@example.com';
```

### ❓ "Halaman login admin ada di mana?"
**URL:** `http://localhost:8000/admin/login`
Jangan bingung dengan `/login` yang merupakan halaman login untuk pasien.

### ❓ "Bagaimana cara mengetahui role akun yang sedang login?"
Lihat di **header kanan atas** dashboard admin:
- Tertulis **"Super Admin"** → Anda login sebagai Super Admin
- Tertulis **"Admin Staff"** → Anda login sebagai Admin Staff

---

*Panduan ini dibuat khusus untuk panel admin MyKlinik911.*
