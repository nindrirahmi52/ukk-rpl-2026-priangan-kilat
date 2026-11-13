<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Tarif Zona (Zona 1: 8rb, Zona 2: 12rb, Zona 3: 20rb)
        $zonas = [
            ['zona' => 1, 'nama_zona' => 'Bandung Raya', 'tarif_per_kg' => 8000],
            ['zona' => 2, 'nama_zona' => 'Jawa Barat Lainnya', 'tarif_per_kg' => 12000],
            ['zona' => 3, 'nama_zona' => 'Luar Jawa Barat', 'tarif_per_kg' => 20000],
        ];
        foreach ($zonas as $z) {
            DB::table('tarif_zonas')->updateOrInsert(['zona' => $z['zona']], $z);
        }

        // 2. Seed Akun Admin & Manajer
        DB::table('users')->updateOrInsert(['username' => 'admin_loket1'], [
            'nama' => 'Admin Loket 1',
            'no_telepon' => '081211112222',
            'password' => Hash::make('admin12345'),
            'role' => 'admin',
            'status_aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        DB::table('users')->updateOrInsert(['username' => 'pak_dedi'], [
            'nama' => 'Pak Dedi (Manajer)',
            'no_telepon' => '081233334444',
            'password' => Hash::make('manajer12345'),
            'role' => 'manajer',
            'status_aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        // 3. Seed Akun Kurir Awal
        $kurirs = [
            ['kode' => 'KUR-01', 'nama' => 'Budi Raharjo', 'hp' => '081234567890', 'aktif' => true],
            ['kode' => 'KUR-02', 'nama' => 'Asep Sunandar', 'hp' => '081322334455', 'aktif' => true],
            ['kode' => 'KUR-03', 'nama' => 'Cecep Supriatna', 'hp' => '081398765432', 'aktif' => true],
            ['kode' => 'KUR-05', 'nama' => 'Dadan Kusnandar', 'hp' => '085711223344', 'aktif' => false],
        ];
        foreach ($kurirs as $k) {
            DB::table('users')->updateOrInsert(['kode_kurir' => $k['kode']], [
                'username' => strtolower($k['kode']),
                'nama' => $k['nama'],
                'no_telepon' => $k['hp'],
                'password' => Hash::make('kurir12345'),
                'role' => 'kurir',
                'status_aktif' => $k['aktif'],
                'wajib_ganti_sandi' => true,
            ]);
        }

        // 4. Seed 1 Pelanggan Default
        DB::table('pelanggans')->updateOrInsert(['no_telepon' => '081322334455'], [
            'nama' => 'Toko Berkah Jaya',
            'alamat' => 'Soreang, Kab. Bandung',
        ]);
    }
}