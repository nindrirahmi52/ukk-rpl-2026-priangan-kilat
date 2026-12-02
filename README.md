# 📦 Priangan Kilat Express — Sistem Manajemen Ekspedisi & Aplikasi Kurir

Aplikasi sistem informasi logistik dan ekspedisi paket berbasis web (**Laravel 13**) yang terintegrasi dengan aplikasi mobile companion untuk kurir (**Ionic / Capacitor Android APK**). Dibangun untuk memenuhi Uji Kompetensi Keahlian (UKK) RPL 2026 (Paket 2).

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

---

## Akun Login & Password Sementara (Sesuai Seeder CSV Panitia)

| Peran (Role) | Platform | Username | Password | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| **Admin Loket** | Web (`/`) | `admin_loket1` | `admin12345` | Input paket, kelola status, setoran COD, hapus paket Retur |
| **Manajer** | Web (`/`) | `pak_dedi` | `manajer12345` | Laporan pendapatan, ubah tarif zona, kelola kurir |
| **Kurir 1** | APK Android | `KUR-01` | `kurir12345` | Hendra Utami (`KUR-01`) |
| **Kurir 2** | APK Android | `KUR-02` | `kurir12345` | Mega Saputra (`KUR-02` — membawa tepat 20 paket `Dikirim`) |
| **Kurir 3** | APK Android | `KUR-03` | `kurir12345` | Mega Santoso (`KUR-03`) |

## Ringkasan Fitur CRUD (Penilaian UKK)
* **Create:** Input transaksi pengiriman paket baru (`/admin/input`), tambah pelanggan (`/admin/pelanggan/simpan`), tambah akun kurir (`/admin/kurir/simpan`).
* **Read:** Lacak resi publik dengan masking nomor HP (`/`), daftar paket & filter status (`/admin/paket`), rekap setoran COD (`/admin/cod-kurir`), dashboard laporan Manajer (`/manajer`).
* **Update:** Transisi status paket (`Diterima` → `Transit` → `Dikirim` → `Terkirim`/`Gagal Kirim`/`Retur`), konfirmasi setoran COD, ubah tarif zona (`/manajer/tarif`), reset sandi & status aktif kurir.
* **Delete:** Hapus paket yang berstatus `Retur` atau `Diterima` (`/admin/paket/{id}` → tombol **Hapus Retur**).

## 8. Lembar Self-Check

### A. Daftar Penerimaan (14 Butir Wajib)

| No | Butir Penerimaan | Klaim (Ya/Tidak) | Langkah Uji Singkat |
| :---: | :--- | :---: | :--- |
| 1 | Input paket (pengirim, penerima, kota tujuan, berat, layanan), nomor resi otomatis, unik, reset harian; nomor telepon divalidasi | Ya | Login Admin -> Input Paket -> Tes isi nomor HP tidak valid (ditolak), perbaiki nomor -> Simpan -> Nomor resi otomatis format `PKE-YYMMDD-0001` unik dan reset harian. |
| 2 | Ongkir otomatis dari zona dan berat (dibulatkan ke atas, minimum 1 kg), Express +50%; ongkir paket lama tidak berubah bila tarif per kg zona diubah *(butir inti)* | Ya | Input paket berat desimal layanan Express (dibulatkan ke atas +50%). Login Manajer -> Ubah tarif per kg zona -> Cek struk & laporan transaksi lama, ongkos kirim tetap menggunakan tarif historis saat transaksi dibuat. |
| 3 | Status berjenjang, loncat ditolak, Terkirim dan Retur final *(butir inti)* | Ya | Coba ubah status paket `Diterima` langsung ke `Dikirim` tanpa lewat `Transit` (ditolak). Selesaikan status ke `Terkirim` atau `Retur`, pastikan status terkunci permanen. |
| 4 | Riwayat setiap perubahan status (waktu, pelaku: Admin atau Kurir, catatan) | Ya | Buka detail paket / halaman cek resi -> Pastikan seluruh riwayat mencatat timestamp, peran/nama pelaku (Admin/Kurir), dan catatan perubahan. |
| 5 | Gagal kirim maksimal 2 kali; setelah gagal kedua, kirim ulang ditolak dan status berikutnya hanya Retur (diubah Admin) | Ya | Kurir input `Gagal Kirim` sebanyak 2 kali -> Admin coba tugaskan ulang (ditolak) -> Admin ubah status menjadi `Retur` (berhasil). |
| 6 | Penugasan ke kurir (status menjadi Dikirim), batas 20 paket berstatus Dikirim per kurir pada saat yang sama; kurir nonaktif tidak bisa ditugaskan | Ya | Tugaskan paket ke kurir demo dengan 20 paket aktif `Dikirim` (ditolak). Nonaktifkan kurir tanpa tanggungan paket -> Coba tugaskan paket (ditolak). |
| 7 | Cek resi publik tanpa login, telepon disamarkan di server | Ya | Akses halaman Cek Resi tanpa login -> Cari resi -> Nomor telepon penerima tampil tersamarkan dari server (`0812****789`) tanpa membocorkan nomor asli di respons jaringan. |
| 8 | Biaya COD 2% (minimum Rp2.000) dibayar pengirim; setoran COD dicatat Admin per paket (hanya paket COD Terkirim, tidak dua kali); rekap COD per kurir belum/sudah disetor (di laporan Manajer) | Ya | Input paket COD (biaya 2%, min. Rp2.000). Setelah status `Terkirim`, Admin catat setoran COD (percobaan ganda ditolak) -> Cek rekap setoran COD per kurir pada laporan Manajer. |
| 9 | Laporan pengiriman dan pendapatan per zona per periode (menurut tanggal masuk); hak akses: tarif hanya bisa diubah Manajer, laporan hanya Manajer (peran lain ditolak, juga bila halaman dibuka lewat alamat langsung), data pelanggan dan kurir hanya diubah Admin | Ya | Login Admin -> Akses URL laporan & tarif Manajer langsung (ditolak). Login Manajer -> Cek laporan periode per zona & ubah tarif; cek menu pelanggan/kurir hanya mode baca. |
| 10 | Data awal CSV diimpor: resi ganda menjadi satu, paket tanpa berat bertanda "perlu verifikasi", telepon dirapikan | Ya | Jalankan perintah impor CSV awal -> Verifikasi data paket historis: resi duplikat tergabung, berat kosong bertanda `perlu verifikasi`, format telepon diseragamkan. |
| 11 | Integrasi Pusat Wilayah (dengan API key), fallback zona manual bila layanan mati atau kota tidak dikenal | Ya | Input paket tujuan kota valid (zona terisi otomatis dari API). Ubah URL/API key di `.env` jadi salah -> Input paket lagi -> Sistem beralih ke pilihan zona manual dan menandai paket `zona manual`. |
| 12 | Akun kurir lengkap (APK): dibuat Admin, login dengan kode kurir (KUR-01 dst.), password minimal 8 karakter, wajib ganti password saat login pertama, ganti password, lupa password direset Admin (wajib ganti saat login berikutnya), logout | Ya | Admin buat/reset akun kurir -> Kurir login di APK memakai kode kurir (`KUR-01` dst.) -> Sistem mewajibkan ganti password (min. 8 karakter) saat login pertama/setelah reset -> Uji ganti password & logout. |
| 13 | Kurir (APK) melihat paket berstatus Dikirim yang ditugaskan kepadanya dan mengubahnya menjadi Terkirim atau Gagal Kirim dengan catatan; paket kurir lain tidak bisa dibuka atau diubah | Ya | Login APK kurir -> Verifikasi daftar paket hanya menampilkan tugas kurir terkait -> Input `Gagal Kirim` tanpa catatan (ditolak), isi catatan (berhasil). Akses ID paket kurir lain ditolak server. |
| 14 | Kurir (APK) melihat paket COD berstatus Terkirim yang diantarnya dan total nilai COD yang belum disetor | Ya | Buka menu/tab COD di APK Kurir -> Verifikasi daftar paket COD berstatus `Terkirim` dan total tagihan COD yang belum disetor sesuai data transaksi kurir. |

### B. Fitur Opsional (Nilai Tambah)

| No | Fitur Opsional | Dikerjakan (Ya/Tidak) |
| :---: | :--- | :---: |
| 01 | Berat volumetrik ($panjang \times lebar \times tinggi \text{ (cm)} \div 6000$), dipakai bila lebih besar dari berat aktual | Ya |
| 02 | Asuransi opsional sebesar 0,5% dari nilai barang | Ya |
| 03 | Laporan performa kurir: persentase paket terkirim dan gagal | Ya |
| 04 | Penanda paket tertahan lebih dari 3 hari di status Transit | Tidak |
| 05 | Reset password lewat email (server email tiruan lokal) | Tidak |
