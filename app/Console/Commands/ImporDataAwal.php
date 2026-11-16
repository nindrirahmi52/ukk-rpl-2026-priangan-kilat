<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ImporDataAwal extends Command
{
    protected $signature = 'impor:data-awal';
    protected $description = 'Impor data awal pelanggan, kurir, dan paket historis dari CSV';

    public function handle(): int
    {
        $basePath = storage_path('app/csv');
        $mapPelanggan = [];

        // 1. Impor Pelanggan
        $filePelanggan = $basePath . '/pelanggan.csv';
        if (file_exists($filePelanggan)) {
            $rows = array_map('str_getcsv', file($filePelanggan));
            $header = array_shift($rows);
            foreach ($rows as $row) {
                if (count($row) < 4 || empty($row[0])) continue;
                $kodePlg = trim($row[0]);
                $noTelp  = trim($row[2]);

                DB::table('pelanggans')->updateOrInsert(
                    ['no_telepon' => $noTelp],
                    [
                        'nama'       => trim($row[1]),
                        'alamat'     => trim($row[3]),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                $mapPelanggan[$kodePlg] = DB::table('pelanggans')
                    ->where('no_telepon', $noTelp)
                    ->value('id');
            }
            $this->info('Pelanggan berhasil diimpor.');
        }

        // 2. Impor Kurir
        $fileKurir = $basePath . '/kurir.csv';
        if (file_exists($fileKurir)) {
            $rows = array_map('str_getcsv', file($fileKurir));
            $header = array_shift($rows);
            foreach ($rows as $row) {
                if (count($row) < 3 || empty($row[0])) continue;
                $kode = strtoupper(trim($row[0]));
                DB::table('users')->updateOrInsert(
                    ['kode_kurir' => $kode],
                    [
                        'username'          => strtolower($kode),
                        'nama'              => trim($row[1]),
                        'no_telepon'        => trim($row[2]),
                        'password'          => Hash::make('kurir12345'),
                        'role'              => 'kurir',
                        'status_aktif'      => isset($row[3]) ? (bool) trim($row[3]) : true,
                        'wajib_ganti_sandi' => true,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]
                );
            }
            $this->info('Kurir berhasil diimpor.');
        }

        // 3. Impor Paket Historis
        $filePaket = $basePath . '/paket_historis.csv';
        if (file_exists($filePaket)) {
            $rows = array_map('str_getcsv', file($filePaket));
            $header = array_shift($rows);
            $defaultZonaId = DB::table('tarif_zonas')->value('id') ?? 1;

            foreach ($rows as $row) {
                if (count($row) < 14 || empty($row[0])) continue;
                $kodePlg     = trim($row[1]);
                $pelangganId = $mapPelanggan[$kodePlg] ?? (DB::table('pelanggans')->value('id') ?? 1);
                $kurirId     = DB::table('users')->where('kode_kurir', strtoupper(trim($row[2])))->value('id');
                $berat       = (float) $row[7];
                $beratBulat  = max(1, (int) ceil($berat));
                $isCod       = (bool) ((int) $row[9]);
                $nilaiCod    = (float) $row[10];
                $asuransi    = (bool) ((int) $row[11]);
                $nilaiBarang = (float) $row[12];
                $ongkir      = $beratBulat * 8000;

                DB::table('pakets')->updateOrInsert(
                    ['nomor_resi' => trim($row[0])],
                    [
                        'pelanggan_id'       => $pelangganId,
                        'zona_id'            => $defaultZonaId,
                        'kurir_id'           => $kurirId,
                        'nama_penerima'      => trim($row[3]),
                        'telepon_penerima'   => trim($row[4]),
                        'alamat_penerima'    => trim($row[5]),
                        'kota_tujuan'        => trim($row[6]),
                        'is_zona_manual'     => false,
                        'perlu_verifikasi'   => false,
                        'berat_aktual'       => $berat,
                        'panjang_cm'         => 0,
                        'lebar_cm'           => 0,
                        'tinggi_cm'          => 0,
                        'berat_bulat_kg'     => $beratBulat,
                        'layanan'            => trim($row[8]) ?: 'Reguler',
                        'tarif_snapshot'     => 8000,
                        'ongkos_kirim'       => $ongkir,
                        'is_cod'             => $isCod,
                        'nilai_cod'          => $nilaiCod,
                        'biaya_cod'          => $isCod ? 2000 : 0,
                        'status_setoran_cod' => 'belum',
                        'pakai_asuransi'     => $asuransi,
                        'nilai_barang'       => $nilaiBarang,
                        'biaya_asuransi'     => $asuransi ? ceil($nilaiBarang * 0.005) : 0,
                        'status_saat_ini'    => trim($row[13]) ?: 'Terkirim',
                        'gagal_kirim_count'  => 0,
                        'tanggal_masuk'      => isset($row[14]) && trim($row[14]) !== '' ? trim($row[14]) : now(),
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]
                );
            }
            $this->info('Paket historis berhasil diimpor.');
        }

        return self::SUCCESS;
    }
}