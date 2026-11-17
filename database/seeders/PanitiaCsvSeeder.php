<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PanitiaCsvSeeder extends Seeder
{
    public static function bacaCsv(string $path): array
    {
        if (!file_exists($path)) return [];
        $rows = [];
        if (($h = fopen($path, 'r')) !== false) {
            $header = fgetcsv($h);
            if ($header) {
                $header = array_map(fn($v) => trim(preg_replace('/^\xEF\xBB\xBF/', '', $v)), $header);
                while (($data = fgetcsv($h)) !== false) {
                    if (count($data) === count($header)) {
                        $rows[] = array_combine($header, array_map('trim', $data));
                    }
                }
            }
            fclose($h);
        }
        return $rows;
    }

    public static function normHp(?string $hp): string
    {
        $hp = preg_replace('/[^0-9]/', '', (string) $hp);
        if (str_starts_with($hp, '62')) $hp = '0' . substr($hp, 2);
        return $hp;
    }

    public static function deteksiZonaId(?string $kota): int
    {
        $k = strtolower(trim((string) $kota));
        $bandungRaya = ['bandung', 'cimahi', 'soreang', 'lembang', 'padalarang', 'sumedang'];
        $jabarLain   = ['bogor', 'depok', 'bekasi', 'tangerang', 'karawang', 'purwakarta', 'subang', 'indramayu', 'cirebon', 'majalengka', 'kuningan', 'garut', 'tasikmalaya', 'ciamis', 'banjar', 'pangandaran', 'sukabumi', 'cianjur'];
        foreach ($bandungRaya as $b) {
            if (str_contains($k, $b)) return DB::table('tarif_zonas')->where('zona', 1)->value('id') ?? 1;
        }
        foreach ($jabarLain as $j) {
            if (str_contains($k, $j)) return DB::table('tarif_zonas')->where('zona', 2)->value('id') ?? 2;
        }
        return DB::table('tarif_zonas')->where('zona', 3)->value('id') ?? 3;
    }

    public function run(): void
    {
        $base = storage_path('app/csv_panitia/UKK_RPL_2026-2027_CSV_Siswa/Varian_B_Ekspedisi');

        // 1. Master Zona Tarif (TIDAK menimpa tarif jika sudah diubah Manajer)
        foreach (self::bacaCsv("$base/Data_Seeder_CSV/master_zona_tarif.csv") as $z) {
            DB::table('tarif_zonas')->insertOrIgnore([
                'zona'         => (int) $z['zona'],
                'nama_zona'    => $z['nama_zona'],
                'tarif_per_kg' => (float) $z['tarif_per_kg'],
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }

        // 2. Akun Admin & Manajer
        DB::table('users')->updateOrInsert(['username' => 'admin_loket1'], [
            'nama' => 'Admin Loket 1', 'no_telepon' => '081211112222',
            'password' => Hash::make('admin12345'), 'role' => 'admin',
            'status_aktif' => true, 'wajib_ganti_sandi' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('users')->updateOrInsert(['username' => 'pak_dedi'], [
            'nama' => 'Pak Dedi (Manajer)', 'no_telepon' => '081233334444',
            'password' => Hash::make('manajer12345'), 'role' => 'manajer',
            'status_aktif' => true, 'wajib_ganti_sandi' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // 3. Import Data_Awal/kurir.csv
        foreach (self::bacaCsv("$base/Data_Awal/kurir.csv") as $k) {
            if (empty($k['kode']) || empty($k['nama'])) continue;
            DB::table('users')->updateOrInsert(['kode_kurir' => strtoupper($k['kode'])], [
                'username'          => strtolower($k['kode']),
                'nama'              => ucwords(strtolower($k['nama'])),
                'no_telepon'        => self::normHp($k['telepon'] ?? ''),
                'password'          => Hash::make('kurir12345'),
                'role'              => 'kurir',
                'status_aktif'      => true,
                'wajib_ganti_sandi' => false,
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }

        // 4. Import Data_Awal/pelanggan.csv (skip duplikat no_telepon / data kosong)
        foreach (self::bacaCsv("$base/Data_Awal/pelanggan.csv") as $pl) {
            $hp = self::normHp($pl['telepon'] ?? '');
            if (empty($pl['nama']) || strlen($hp) < 9) continue;
            if (!DB::table('pelanggans')->where('no_telepon', $hp)->exists()) {
                DB::table('pelanggans')->insert([
                    'nama'       => ucwords(strtolower($pl['nama'])),
                    'no_telepon' => $hp,
                    'alamat'     => trim(($pl['alamat'] ?? '') . ', ' . ($pl['kota'] ?? ''), ', '),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 5. Import Data_Awal/paket_historis.csv (skip invalid kurir / duplikat resi / berat <= 0)
        $validStatus = ['Diterima', 'Transit', 'Dikirim', 'Terkirim', 'Gagal Kirim', 'Retur'];
        foreach (self::bacaCsv("$base/Data_Awal/paket_historis.csv") as $pk) {
            $resi   = strtoupper($pk['no_resi'] ?? '');
            $berat  = (float) ($pk['berat_kg'] ?? 0);
            $status = $pk['status'] ?? 'Diterima';
            $kodeK  = strtoupper($pk['kode_kurir'] ?? '');

            if (empty($resi) || $berat <= 0 || !in_array($status, $validStatus)) continue;
            if (DB::table('pakets')->where('nomor_resi', $resi)->exists()) continue;

            $kurirId = null;
            if (!empty($kodeK)) {
                $kurirId = DB::table('users')->where('role', 'kurir')->where('kode_kurir', $kodeK)->value('id');
                if (!$kurirId) continue; // Lewati kurir tidak terdaftar (mis. KUR-07)
            }

            $namaPengirim = ucwords(strtolower($pk['pengirim'] ?? 'Pelanggan Umum'));
            $pelangganId = DB::table('pelanggans')->whereRaw('LOWER(nama) = ?', [strtolower($namaPengirim)])->value('id');
            if (!$pelangganId) {
                $pelangganId = DB::table('pelanggans')->insertGetId([
                    'nama' => $namaPengirim, 'no_telepon' => '081200000000',
                    'alamat' => 'Bandung', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $zonaId = self::deteksiZonaId($pk['kota_tujuan'] ?? 'Bandung');
            $tarif  = DB::table('tarif_zonas')->where('id', $zonaId)->value('tarif_per_kg') ?? 8000;
            $bulat  = max(1, (int) ceil($berat));
            $layanan = ($pk['layanan'] ?? 'Reguler') === 'Express' ? 'Express' : 'Reguler';
            $ongkir = $bulat * $tarif * ($layanan === 'Express' ? 1.5 : 1);
            $nilaiCod = (float) ($pk['nilai_cod'] ?? 0);
            $isCod = $nilaiCod > 0;
            $tgl = !empty($pk['tanggal_terima']) ? $pk['tanggal_terima'] . ' 09:00:00' : now();

            $paketId = DB::table('pakets')->insertGetId([
                'nomor_resi' => $resi, 'pelanggan_id' => $pelangganId, 'kurir_id' => $kurirId,
                'zona_id' => $zonaId, 'nama_penerima' => ucwords(strtolower($pk['penerima'] ?? 'Penerima')),
                'telepon_penerima' => self::normHp($pk['telepon_penerima'] ?? '081200000001'),
                'alamat_penerima' => 'Alamat Tujuan ' . ($pk['kota_tujuan'] ?? 'Bandung'),
                'kota_tujuan' => $pk['kota_tujuan'] ?? 'Bandung',
                'berat_aktual' => $berat, 'berat_bulat_kg' => $bulat, 'layanan' => $layanan,
                'tarif_snapshot' => $tarif, 'ongkos_kirim' => $ongkir,
                'is_cod' => $isCod, 'nilai_cod' => $nilaiCod, 'biaya_cod' => $isCod ? 2000 : 0,
                'status_setoran_cod' => 'belum', 'status_saat_ini' => $status,
                'gagal_kirim_count' => $status === 'Retur' ? 2 : ($status === 'Gagal Kirim' ? 1 : 0),
                'tanggal_masuk' => $tgl, 'created_at' => $tgl, 'updated_at' => now(),
            ]);

            DB::table('riwayat_statuses')->insert([
                'paket_id' => $paketId, 'user_id' => 1, 'status' => $status,
                'catatan' => 'Impor data historis awal', 'waktu' => $tgl,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // 6. Seed Paket Dikirim KUR-02 (genapkan hingga KUR-02 tepat membawa 20 paket Dikirim)
        $kur02 = DB::table('users')->where('kode_kurir', 'KUR-02')->first();
        if ($kur02) {
            $aktifKur02 = DB::table('pakets')
                ->where('kurir_id', $kur02->id)
                ->where('status_saat_ini', 'Dikirim')
                ->count();

            $pelDefault = DB::table('pelanggans')->value('id') ?? 1;
            $idx = 1;
            foreach (self::bacaCsv("$base/Data_Seeder_CSV/seed_paket_dikirim.csv") as $sd) {
                if ($aktifKur02 >= 20) break;
                $resi = 'PKE-SEED-' . str_pad($idx++, 4, '0', STR_PAD_LEFT);
                if (DB::table('pakets')->where('nomor_resi', $resi)->exists()) continue;

                $zonaId = DB::table('tarif_zonas')->where('zona', (int) ($sd['zona'] ?? 1))->value('id') ?? 1;
                $tarif  = DB::table('tarif_zonas')->where('id', $zonaId)->value('tarif_per_kg') ?? 8000;
                $berat  = max(1, (int) ceil((float) ($sd['berat_kg'] ?? 1)));

                $pid = DB::table('pakets')->insertGetId([
                    'nomor_resi' => $resi, 'pelanggan_id' => $pelDefault, 'kurir_id' => $kur02->id,
                    'zona_id' => $zonaId, 'nama_penerima' => $sd['penerima'],
                    'telepon_penerima' => self::normHp($sd['telepon_penerima']),
                    'alamat_penerima' => $sd['alamat_penerima'], 'kota_tujuan' => $sd['kota_tujuan'],
                    'berat_aktual' => $berat, 'berat_bulat_kg' => $berat, 'layanan' => $sd['layanan'] ?? 'Reguler',
                    'tarif_snapshot' => $tarif, 'ongkos_kirim' => $berat * $tarif,
                    'status_saat_ini' => 'Dikirim', 'tanggal_masuk' => now(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                DB::table('riwayat_statuses')->insert([
                    'paket_id' => $pid, 'user_id' => 1, 'status' => 'Dikirim',
                    'catatan' => 'Paket demo seeder untuk KUR-02', 'waktu' => now(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $aktifKur02++;
            }
        }
    }
}
