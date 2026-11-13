<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('riwayat_statuses');
        Schema::dropIfExists('pakets');
        Schema::dropIfExists('tarif_zonas');
        Schema::dropIfExists('pelanggans');
        Schema::dropIfExists('users');

        // 1. Tabel Users (Admin, Manajer, Kurir)
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kurir')->nullable()->unique(); // Contoh: KUR-01
            $table->string('nama');
            $table->string('username')->unique();
            $table->string('no_telepon', 20)->nullable();
            $table->string('password');
            $table->enum('role', ['admin', 'manajer', 'kurir'])->default('kurir');
            $table->boolean('status_aktif')->default(true);
            $table->boolean('wajib_ganti_sandi')->default(false);
            $table->string('api_token', 80)->nullable()->unique();
            $table->timestamps();
        });

        // 2. Tabel Pelanggan
        Schema::create('pelanggans', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('no_telepon', 20);
            $table->text('alamat')->nullable();
            $table->timestamps();
        });

        // 3. Tabel Tarif Zona
        Schema::create('tarif_zonas', function (Blueprint $table) {
            $table->id();
            $table->integer('zona')->unique(); // 1, 2, 3
            $table->string('nama_zona');
            $table->double('tarif_per_kg');
            $table->timestamps();
        });

        // 4. Tabel Paket (Inti Transaksi)
        Schema::create('pakets', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_resi')->unique(); // PKE-YYMMDD-0001
            $table->foreignId('pelanggan_id')->constrained('pelanggans')->cascadeOnDelete();
            $table->foreignId('kurir_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('zona_id')->constrained('tarif_zonas');
            $table->string('nama_penerima');
            $table->string('telepon_penerima', 20);
            $table->text('alamat_penerima');
            $table->string('kota_tujuan');
            $table->boolean('is_zona_manual')->default(false);

            // Berat & Opsional O1 Volumetrik
            $table->double('berat_aktual')->nullable();
            $table->double('panjang_cm')->default(0);
            $table->double('lebar_cm')->default(0);
            $table->double('tinggi_cm')->default(0);
            $table->integer('berat_bulat_kg')->default(1);
            $table->boolean('perlu_verifikasi')->default(false);

            // Layanan, Ongkir Snapshot, COD & Asuransi O2
            $table->enum('layanan', ['Reguler', 'Express'])->default('Reguler');
            $table->double('tarif_snapshot');
            $table->double('ongkos_kirim');
            $table->boolean('is_cod')->default(false);
            $table->double('nilai_cod')->default(0);
            $table->double('biaya_cod')->default(0);
            $table->enum('status_setoran_cod', ['belum', 'sudah'])->default('belum');
            $table->boolean('pakai_asuransi')->default(false);
            $table->double('nilai_barang')->default(0);
            $table->double('biaya_asuransi')->default(0);

            // Status Berjenjang
            $table->enum('status_saat_ini', ['Diterima', 'Transit', 'Dikirim', 'Terkirim', 'Gagal Kirim', 'Retur'])->default('Diterima');
            $table->integer('gagal_kirim_count')->default(0);
            $table->dateTime('tanggal_masuk');
            $table->timestamps();
        });

        // 5. Tabel Riwayat Status
        Schema::create('riwayat_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paket_id')->constrained('pakets')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status');
            $table->text('catatan')->nullable();
            $table->dateTime('waktu');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_statuses');
        Schema::dropIfExists('pakets');
        Schema::dropIfExists('tarif_zonas');
        Schema::dropIfExists('pelanggans');
        Schema::dropIfExists('users');
    }
};