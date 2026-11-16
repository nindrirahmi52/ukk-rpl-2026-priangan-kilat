<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $kurir = DB::table('users')->where('kode_kurir', 'KUR-01')->first();
        if (!$kurir) {
            $kurirId = DB::table('users')->insertGetId([
                'kode_kurir'        => 'KUR-01',
                'username'          => 'kur-01',
                'nama'              => 'Asep Sunandar',
                'no_telepon'        => '081234567801',
                'password'          => Hash::make('kurir12345'),
                'role'              => 'kurir',
                'status_aktif'      => true,
                'wajib_ganti_sandi' => true,
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        } else {
            $kurirId = $kurir->id;
            DB::table('users')->where('id', $kurirId)->update(['status_aktif' => true]);
        }

        $pelangganId = DB::table('pelanggans')->value('id') ?? 1;
        $zonaId      = DB::table('tarif_zonas')->where('zona', 1)->value('id') ?? 1;

        $aktifSekarang = DB::table('pakets')
            ->where('kurir_id', $kurirId)
            ->where('status_saat_ini', 'Dikirim')
            ->count();

        for ($i = $aktifSekarang + 1; $i <= 20; $i++) {
            $resiDemo = 'PKE-DEMO-' . str_pad($i, 4, '0', STR_PAD_LEFT);

            if (!DB::table('pakets')->where('nomor_resi', $resiDemo)->exists()) {
                $isCod = ($i % 2 === 0);
                $nilaiCod = $isCod ? 50000 : 0;

                $paketId = DB::table('pakets')->insertGetId([
                    'nomor_resi'         => $resiDemo,
                    'pelanggan_id'       => $pelangganId,
                    'zona_id'            => $zonaId,
                    'kurir_id'           => $kurirId,
                    'nama_penerima'      => 'Penerima Demo ' . $i,
                    'telepon_penerima'   => '0812990000' . str_pad($i, 2, '0', STR_PAD_LEFT),
                    'alamat_penerima'    => 'Jl. Raya Katapang No. ' . $i . ', Kab. Bandung',
                    'kota_tujuan'        => 'Bandung',
                    'is_zona_manual'     => false,
                    'perlu_verifikasi'   => false,
                    'berat_aktual'       => 1.5,
                    'panjang_cm'         => 0,
                    'lebar_cm'           => 0,
                    'tinggi_cm'          => 0,
                    'berat_bulat_kg'     => 2,
                    'layanan'            => 'Reguler',
                    'tarif_snapshot'     => 8000,
                    'ongkos_kirim'       => 16000,
                    'is_cod'             => $isCod,
                    'nilai_cod'          => $nilaiCod,
                    'biaya_cod'          => $isCod ? 2000 : 0,
                    'status_setoran_cod' => 'belum',
                    'pakai_asuransi'     => false,
                    'nilai_barang'       => 0,
                    'biaya_asuransi'     => 0,
                    'status_saat_ini'    => 'Dikirim',
                    'gagal_kirim_count'  => 0,
                    'tanggal_masuk'      => now(),
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);

                DB::table('riwayat_statuses')->insert([
                    'paket_id' => $paketId,
                    'user_id'  => 1,
                    'status'   => 'Dikirim',
                    'catatan'  => 'Paket demo ditugaskan ke KUR-01',
                    'waktu'    => now(),
                ]);
            }
        }
    }
}