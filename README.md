# 📦 Priangan Kilat Express — Sistem Manajemen Ekspedisi & Aplikasi Kurir

Aplikasi sistem informasi logistik dan ekspedisi paket berbasis web (**Laravel 11**) yang terintegrasi dengan aplikasi mobile companion untuk kurir (**Ionic / Capacitor Android APK**). Dibangun untuk memenuhi Uji Kompetensi Keahlian (UKK) RPL 2026 (Paket 2).

---

## FITUR UTAMA

### 1. Portal Publik & Pelanggan
- **Cek Ongkir Otomatis:** Kalkulasi tarif pengiriman berdasarkan zona tujuan, berat aktual vs. berat volumetrik (`(P × L × T) / 6000` pembulatan ke atas), jenis layanan (**Reguler / Express**), biaya COD, dan asuransi barang.
- **Lacak Resi Real-Time:** Pelacakan status pengiriman paket secara kronologis berdasarkan nomor resi (`PKE-YYYYMMDD-XXXX`).

### 2. Dashboard Admin Operasional
- **Input & Manajemen Paket:** Pembuatan resi otomatis, penentuan zona manual/otomatis, dan verifikasi paket.
- **Penugasan Kurir:** Alokasi paket berstatus *Siap Dikirim* kepada kurir aktif (`KUR-XX`).
- **Rekonsiliasi & Setoran COD:** Pencatatan dan validasi setoran uang tunai COD dari kurir ke kasir/admin.

### 3. Dashboard Manajer
- **Ringkasan Eksekutif & Laporan:** Monitoring performa pengiriman, tingkat keberhasilan (*delivery rate*), total pendapatan ongkir, dan rekapitulasi dana COD.

### 4. Aplikasi Mobile Kurir (Android APK)
- **Daftar Tugas Harian:** Menampilkan paket berstatus *Dikirim* yang ditugaskan khusus kepada kurir yang login.
- **Update Status Pengiriman:** Pembaruan status langsung dari lapangan (**Terkirim** atau **Gagal Kirim** beserta catatan kendala) yang tersinkronisasi ke server Laravel melalui REST API.

---

## 🛠️ Tech Stack & Arsitektur

- **Backend & Web:** PHP 8.3, Laravel 13, Bootstrap 5
- **Database:** MySQL / MariaDB
- **Mobile App:** HTML5, CSS3, JavaScript, Ionic / Capacitor (Android Gradle Build)
- **Dokumentasi & Desain:** ERD, UML (Use Case, Class, Activity/State Diagram)

---

## 📂 Struktur Repositori

```text
priangan-kilat/
├── apk/                    # File installer Android (.apk) untuk kurir
├── app/
│   ├── Console/Commands/   # Artisan command impor data awal CSV (ImporDataAwal.php)
│   └── Http/Controllers/   # Logic transaksi, tarif, API kurir, & laporan
├── database/
│   ├── migrations/         # Skema tabel users, pelanggans, tarif_zonas, pakets, riwayat_statuses
│   └── seeders/            # Seeder akun default, zona tarif, & DemoSeeder (20 paket kurir)
├── docs/
│   ├── erd/                # Entity Relationship Diagram
│   └── uml/                # Use Case, Class, dan Activity/State Diagram
└── storage/app/csv/        # Direktori file CSV data awal (pelanggan, kurir, paket historis)
---

## Akun Login Demo (Seeder)

| Peran (Role) | Akses Platform | Username / Email / Kode | Password |
| :--- | :--- | :--- | :--- |
| **Admin Loket** | Web Portal (`/login`) | `admin@priangankilat.id` *(atau cek seeder)* | `password` / `admin12345` |
| **Manajer** | Web Portal (`/login`) | `manajer@priangankilat.id` *(atau cek seeder)* | `password` / `manajer12345` |
| **Kurir 1** | Aplikasi Android (APK) | `KUR-01` | `kurir12345` |
| **Kurir 2** | Aplikasi Android (APK) | `KUR-02` | `kurir12345` |

> **Catatan:** Jalankan `grep -rn "@" database/seeders/` jika ingin memastikan alamat email persis yang di-generate oleh seeder.

---

## Pemetaan Fitur CRUD (Standar UKK)

| Operasi | Modul / Fitur | Lokasi Akses |
| :--- | :--- | :--- |
| **Create** | Input transaksi paket baru (auto-resi, berat volumetrik, lock ongkir), tambah akun kurir, tambah log tracking | Admin (`Input Pengiriman`), Manajer (`Kelola Kurir`) |
| **Read** | Lacak resi publik (sensor nomor HP), daftar paket per status, rekap setoran COD, laporan pendapatan | Publik (`/`), Admin (`Manajemen Paket`), Manajer (`Laporan`) |
| **Update** | Update status paket (`Diterima` → `Transit` → `Dikirim` → `Terkirim`/`Gagal Kirim`/`Retur`), konfirmasi setoran COD, ubah tarif zona | Admin (`Manajemen Paket`), Manajer (`Master Zona`), APK Kurir |
| **Delete** | Hapus data paket yang berstatus `Diterima` (batal loket) atau `Retur` (retur selesai) | Admin (`Manajemen Paket` → tombol **Hapus**) |
