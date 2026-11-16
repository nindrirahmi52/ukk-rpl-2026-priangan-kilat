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