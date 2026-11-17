<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

class EkspedisiController extends Controller
{
    /**
     * 1. HALAMAN PUBLIK (CEK RESI TANPA LOGIN)
     * Menampilkan riwayat perjalanan paket dan menyamarkan nomor HP penerima di sisi server
     * agar nomor utuh tidak bocor ke browser publik (sesuai Butir 4 & 7).
     */
    public function publik(Request $req)
    {
        $paket = null;
        $riwayats = [];
        $telepon_samaran = null;

        if ($req->filled('resi')) {
            // Cari paket berdasarkan nomor resi yang diketik pelanggan
            $paket = DB::table('pakets')->where('nomor_resi', $req->resi)->first();

            if ($paket) {
                // Sensor nomor HP di server: ambil 4 digit awal + **** + 3 digit akhir
                $hp = $paket->telepon_penerima;
                $telepon_samaran = substr($hp, 0, 4) . '****' . substr($hp, -3);

                // Ambil jejak riwayat status diurutkan dari waktu terbaru
                $riwayats = DB::table('riwayat_statuses')
                    ->where('paket_id', $paket->id)
                    ->orderBy('waktu', 'desc')
                    ->get();
            }
        }

        return view('publik', compact('paket', 'riwayats', 'telepon_samaran'));
    }

    /**
     * 2. PROSES LOGIN & LOGOUT PETUGAS WEB (ADMIN & MANAJER)
     * Mengecek kecocokan username & password ter-hash, lalu menyimpan peran ke session.
     */
    public function login(Request $req)
    {
        $user = DB::table('users')->where('username', $req->username)->first();

        // Tolak jika user tidak ditemukan atau password salah
        if (!$user || !Hash::check($req->password, $user->password)) {
            return back()->with('error', 'Username atau password salah!');
        }

        // Simpan identitas dan role ke session server
        session([
            'user_id' => $user->id,
            'nama'    => $user->nama,
            'role'    => $user->role
        ]);

        // Arahkan dashboard sesuai hak akses masing-masing
        return $user->role == 'manajer' ? redirect('/manajer') : redirect('/admin/input');
    }

    public function logout()
    {
        session()->flush();
        return redirect('/');
    }

    /**
     * 3. FORM INPUT PAKET BARU (KHUSUS ADMIN LOKET)
     */
    public function formInput()
    {
        // Blokir jika yang mengakses bukan Admin (misal Manajer tembak URL langsung)
        if (session('role') != 'admin') abort(403, 'Akses khusus Admin!');

        $pelanggans = DB::table('pelanggans')->get();
        $resi_otomatis = $this->buatResiHarian();

        return view('admin_input', compact('pelanggans', 'resi_otomatis'));
    }

    /**
     * GENERATOR NOMOR RESI OTOMATIS (Format: PKE-YYMMDD-0001)
     * Mengecek resi terakhir hari ini di database dan menaikkan nomor urutnya (+1),
     * otomatis reset ke 0001 saat ganti tanggal (sesuai Butir 1).
     */
    private function buatResiHarian()
    {
        $prefix = 'PKE-' . date('ymd') . '-';
        $terakhir = DB::table('pakets')
            ->where('nomor_resi', 'like', $prefix . '%')
            ->orderBy('nomor_resi', 'desc')
            ->first();

        $urut = $terakhir ? ((int) substr($terakhir->nomor_resi, -4) + 1) : 1;
        return $prefix . str_pad($urut, 4, '0', STR_PAD_LEFT);
    }

    /**
     * INTEGRASI API PUSAT WILAYAH + FALLBACK ZONA MANUAL (Butir 11)
     * Memanggil endpoint GET /wilayah?kota=... dengan header X-API-Key dari .env.
     * Jika layanan mati, timeout, API key salah (401), atau kota tidak dikenal (zona: null),
     * sistem otomatis memakai zona pilihan manual Admin tanpa crash.
     */
    private function cekZonaDariApi($kotaTujuan, $zonaPilihanAdmin)
    {
        try {
            $response = Http::timeout(3)->withHeaders([
                'X-API-Key' => env('LAYANAN_API_KEY')
            ])->get(env('LAYANAN_URL') . '/wilayah', [
                'kota' => $kotaTujuan
            ]);

            // Jika API merespons 200 OK dan mengembalikan angka zona yang valid
            if ($response->successful() && $response->json('zona') !== null) {
                return [
                    'zona_angka' => (int) $response->json('zona'),
                    'is_manual'  => false
                ];
            }
        } catch (\Exception $e) {
            // Tangkap error jaringan/timeout agar loket tetap berjalan normal
        }

        // Fallback ke input manual Admin jika API gagal atau kota tidak terdaftar
        return [
            'zona_angka' => (int) $zonaPilihanAdmin,
            'is_manual'  => true
        ];
    }

    /**
     * 4. SIMPAN TRANSAKSI PAKET BARU (Butir Inti 2, 1, 8, 11 + Opsional O1 & O2)
     * Menghitung pembulatan berat, volumetrik, ongkir terkunci (snapshot), COD 2%, dan asuransi.
     */
    public function simpanPaket(Request $req)
    {
        if (session('role') != 'admin') abort(403);

        // Validasi nomor telepon wajib angka murni dan minimal 10 digit
        if (!ctype_digit($req->telepon_penerima) || strlen($req->telepon_penerima) < 10) {
            return back()->with('error', 'Nomor telepon wajib angka minimal 10 digit!');
        }

        // Cek zona tujuan ke API Pusat Wilayah (otomatis fallback jika mati/tidak dikenal)
        $hasilZona = $this->cekZonaDariApi($req->kota_tujuan, $req->zona_id);
        $zona = DB::table('tarif_zonas')->where('zona', $hasilZona['zona_angka'])->first();
        $tarif_per_kg = $zona ? $zona->tarif_per_kg : 8000;

        // Hitung berat volumetrik: (P x L x T) / 6000 (Fitur Opsional O1)
        $berat_vol = (($req->panjang_cm ?? 0) * ($req->lebar_cm ?? 0) * ($req->tinggi_cm ?? 0)) / 6000;

        // Ambil nilai terbesar antara berat timbangan aktual vs volumetrik, bulatkan ke atas min 1 kg
        $berat_pakai = max($req->berat_aktual, $berat_vol);
        $berat_bulat = max(1, (int) ceil($berat_pakai));

        // Hitung ongkos kirim dasar, tambah +50% jika layanan Express
        $ongkir = $berat_bulat * $tarif_per_kg;
        if ($req->layanan == 'Express') {
            $ongkir = $ongkir + ($ongkir * 0.5);
        }

        // Hitung biaya layanan COD 2% dari nilai barang (minimum Rp2.000)
        $nilai_cod = (float) ($req->nilai_cod ?? 0);
        $is_cod = $nilai_cod > 0;
        $biaya_cod = $is_cod ? max(2000, $nilai_cod * 0.02) : 0;

        // Hitung asuransi opsional 0,5% dari nilai barang (Fitur Opsional O2)
        $pakai_asuransi = $req->has('pakai_asuransi');
        $nilai_barang = (float) ($req->nilai_barang ?? 0);
        $biaya_asuransi = $pakai_asuransi ? ($nilai_barang * 0.005) : 0;

        $resi = $this->buatResiHarian();

        // Simpan data paket beserta tarif_snapshot agar perubahan harga zona di masa depan
        // tidak mengubah ongkir transaksi lama (Butir Inti 2)
        $paket_id = DB::table('pakets')->insertGetId([
            'nomor_resi'         => $resi,
            'pelanggan_id'       => $req->pelanggan_id,
            'zona_id'            => $zona->id,
            'nama_penerima'      => $req->nama_penerima,
            'telepon_penerima'   => $req->telepon_penerima,
            'alamat_penerima'    => $req->alamat_penerima,
            'kota_tujuan'        => $req->kota_tujuan,
            'is_zona_manual'     => $hasilZona['is_manual'],
            'berat_aktual'       => $req->berat_aktual,
            'panjang_cm'         => $req->panjang_cm ?? 0,
            'lebar_cm'           => $req->lebar_cm ?? 0,
            'tinggi_cm'          => $req->tinggi_cm ?? 0,
            'berat_bulat_kg'     => $berat_bulat,
            'layanan'            => $req->layanan,
            'tarif_snapshot'     => $tarif_per_kg,
            'ongkos_kirim'       => $ongkir,
            'is_cod'             => $is_cod,
            'nilai_cod'          => $nilai_cod,
            'biaya_cod'          => $biaya_cod,
            'status_setoran_cod' => 'belum',
            'pakai_asuransi'     => $pakai_asuransi,
            'nilai_barang'       => $nilai_barang,
            'biaya_asuransi'     => $biaya_asuransi,
            'status_saat_ini'    => 'Diterima',
            'gagal_kirim_count'  => 0,
            'tanggal_masuk'      => now(),
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        // Catat log riwayat pertama kali paket diterima di loket (Butir 4)
        DB::table('riwayat_statuses')->insert([
            'paket_id' => $paket_id,
            'user_id'  => session('user_id'),
            'status'   => 'Diterima',
            'catatan'  => 'Paket diterima di loket Hub Bandung Raya',
            'waktu'    => now(),
        ]);

        return redirect('/admin/paket')->with('pesan', 'Paket berhasil disimpan: ' . $resi);
    }

    /**
     * 5. DAFTAR PAKET & STATE MACHINE STATUS BERJENJANG (Butir Inti 3, 5, 6 + O4)
     * Mengatur alur status agar tidak bisa loncat, membatasi beban kurir maksimal 20 paket,
     * dan memaksa Retur setelah 2x gagal kirim.
     */
    public function daftarPaket()
    {
        if (session('role') != 'admin') abort(403);

        // Hitung statistik ringkas untuk kartu indikator di atas tabel
        $jml_tertahan   = DB::table('pakets')->where('status_saat_ini', 'Transit')
                            ->where('updated_at', '<=', now()->subDays(3))->count();
        $jml_dikirim    = DB::table('pakets')->where('status_saat_ini', 'Dikirim')->count();
        $jml_verifikasi = DB::table('pakets')->where('perlu_verifikasi', true)->count();

        // Ambil daftar paket beserta nama kurir & zona untuk ditampilkan di tabel
        $pakets = DB::table('pakets')
            ->leftJoin('users', 'pakets.kurir_id', '=', 'users.id')
            ->leftJoin('tarif_zonas', 'pakets.zona_id', '=', 'tarif_zonas.id')
            ->select('pakets.*', 'users.kode_kurir', 'users.nama as nama_kurir', 'tarif_zonas.zona as angka_zona')
            ->orderBy('pakets.id', 'desc')
            ->get();

        // Ambil daftar kurir aktif beserta jumlah paket aktif yang sedang dibawa
        $kurirs = DB::table('users')
            ->where('role', 'kurir')
            ->where('status_aktif', true)
            ->get()
            ->map(function ($k) {
                $k->beban_aktif = DB::table('pakets')
                    ->where('kurir_id', $k->id)
                    ->where('status_saat_ini', 'Dikirim')
                    ->count();
                return $k;
            });

        return view('admin_paket', compact('pakets', 'kurirs', 'jml_tertahan', 'jml_dikirim', 'jml_verifikasi'));
    }

    public function ubahStatus(Request $req)
    {
        if (session('role') != 'admin') abort(403);

        $paket = DB::table('pakets')->where('id', $req->paket_id)->first();
        if (!$paket) return back()->with('error', 'Paket tidak ditemukan!');

        // Kunci status final: Terkirim dan Retur tidak dapat diubah lagi
        if (in_array($paket->status_saat_ini, ['Terkirim', 'Retur'])) {
            return back()->with('error', 'Status Terkirim atau Retur sudah final!');
        }

        // Tahap 1: Diterima -> Transit
        if ($req->aksi == 'ke_transit' && $paket->status_saat_ini == 'Diterima') {
            DB::table('pakets')->where('id', $paket->id)->update([
                'status_saat_ini' => 'Transit',
                'updated_at'      => now()
            ]);
            DB::table('riwayat_statuses')->insert([
                'paket_id' => $paket->id,
                'user_id'  => session('user_id'),
                'status'   => 'Transit',
                'catatan'  => 'Paket berada di ruang sortir Hub Bandung Raya',
                'waktu'    => now(),
            ]);
            return back()->with('pesan', 'Status diubah ke Transit!');
        }

        // Tahap 2: Transit / Gagal Kirim (belum 2x) -> Dikirim (wajib pilih kurir aktif)
        if ($req->aksi == 'tugaskan_kurir' && in_array($paket->status_saat_ini, ['Transit', 'Gagal Kirim'])) {
            // Tolak kirim ulang jika sudah gagal 2 kali (Butir 5)
            if ($paket->status_saat_ini == 'Gagal Kirim' && $paket->gagal_kirim_count >= 2) {
                return back()->with('error', 'Sudah gagal 2x, hanya boleh diproses Retur!');
            }

            // Pastikan kurir ada dan berstatus aktif (Butir 6)
            $kurir = DB::table('users')->where('id', $req->kurir_id)->where('status_aktif', true)->first();
            if (!$kurir) return back()->with('error', 'Kurir tidak ditemukan atau sedang nonaktif!');

            // Cek batas muatan maksimal 20 paket aktif berstatus Dikirim per kurir (Butir 6)
            $beban = DB::table('pakets')
                ->where('kurir_id', $kurir->id)
                ->where('status_saat_ini', 'Dikirim')
                ->count();

            if ($beban >= 20) {
                return back()->with('error', 'Ditolak! Kurir ' . $kurir->kode_kurir . ' sudah membawa 20 paket aktif.');
            }

            DB::table('pakets')->where('id', $paket->id)->update([
                'kurir_id'        => $kurir->id,
                'status_saat_ini' => 'Dikirim',
                'updated_at'      => now()
            ]);
            DB::table('riwayat_statuses')->insert([
                'paket_id' => $paket->id,
                'user_id'  => session('user_id'),
                'status'   => 'Dikirim',
                'catatan'  => 'Ditugaskan ke kurir ' . $kurir->kode_kurir,
                'waktu'    => now(),
            ]);
            return back()->with('pesan', 'Paket berhasil ditugaskan ke ' . $kurir->kode_kurir);
        }

        // Tahap 3: Gagal Kirim (>= 2x) -> Retur (Final)
        if ($req->aksi == 'ke_retur' && $paket->status_saat_ini == 'Gagal Kirim' && $paket->gagal_kirim_count >= 2) {
            DB::table('pakets')->where('id', $paket->id)->update([
                'status_saat_ini' => 'Retur',
                'updated_at'      => now()
            ]);
            DB::table('riwayat_statuses')->insert([
                'paket_id' => $paket->id,
                'user_id'  => session('user_id'),
                'status'   => 'Retur',
                'catatan'  => 'Dikembalikan ke pengirim setelah 2x gagal kirim',
                'waktu'    => now(),
            ]);
            return back()->with('pesan', 'Paket berhasil diproses Retur!');
        }

        // Tolak semua permintaan perubahan status yang melompati urutan
        return back()->with('error', 'Tidak boleh loncat status!');
    }

    /**
     * 6. HALAMAN SETORAN COD, KELOLA KURIR & PELANGGAN (Butir 6, 8, 9, 12)
     */
    public function halamanCodKurir()
    {
        if (session('role') != 'admin') abort(403);

        // Ambil semua paket COD beserta info kurirnya
        $paketCod = DB::table('pakets')
            ->leftJoin('users', 'pakets.kurir_id', '=', 'users.id')
            ->where('pakets.is_cod', true)
            ->select('pakets.*', 'users.kode_kurir', 'users.nama as nama_kurir')
            ->orderBy('pakets.id', 'desc')
            ->get();

        // Ambil daftar seluruh kurir beserta jumlah beban aktifnya
        $kurirs = DB::table('users')
            ->where('role', 'kurir')
            ->get()
            ->map(function ($k) {
                $k->beban_aktif = DB::table('pakets')
                    ->where('kurir_id', $k->id)
                    ->where('status_saat_ini', 'Dikirim')
                    ->count();
                return $k;
            });

        $pelanggans = DB::table('pelanggans')->orderBy('id', 'desc')->get();

        return view('admin_cod_kurir', compact('paketCod', 'kurirs', 'pelanggans'));
    }

    // Konfirmasi uang COD sudah disetor kurir (hanya paket Terkirim & belum disetor)
    public function konfirmasiSetoranCod(Request $req)
    {
        if (session('role') != 'admin') abort(403);

        $paket = DB::table('pakets')->where('id', $req->paket_id)->first();
        if (!$paket || !$paket->is_cod || $paket->status_saat_ini != 'Terkirim') {
            return back()->with('error', 'Setoran hanya bisa dicatat untuk paket COD berstatus Terkirim!');
        }
        if ($paket->status_setoran_cod == 'sudah') {
            return back()->with('error', 'Setoran COD paket ini sudah pernah dicatat!');
        }

        DB::table('pakets')->where('id', $paket->id)->update([
            'status_setoran_cod' => 'sudah',
            'updated_at'         => now()
        ]);

        return back()->with('pesan', 'Setoran COD resi ' . $paket->nomor_resi . ' berhasil dicatat lunas!');
    }

    public function simpanKurir(Request $req)
    {
        if (session('role') != 'admin') abort(403);

        if (!ctype_digit($req->no_telepon) || strlen($req->no_telepon) < 10 || strlen($req->password_awal) < 8) {
            return back()->with('error', 'Telepon min 10 angka & password min 8 karakter!');
        }

        DB::table('users')->insert([
            'kode_kurir'        => strtoupper($req->kode_kurir),
            'username'          => strtolower($req->kode_kurir),
            'nama'              => $req->nama,
            'no_telepon'        => $req->no_telepon,
            'password'          => Hash::make($req->password_awal),
            'role'              => 'kurir',
            'status_aktif'      => true,
            'wajib_ganti_sandi' => true,
            'created_at'        => now(),
        ]);

        return back()->with('pesan', 'Akun kurir baru berhasil dibuat!');
    }

    // Aktifkan / Nonaktifkan kurir (tolak nonaktif jika masih bawa paket Dikirim - Butir 6)
    public function toggleStatusKurir(Request $req)
    {
        if (session('role') != 'admin') abort(403);

        $kurir = DB::table('users')->where('id', $req->kurir_id)->where('role', 'kurir')->first();
        if (!$kurir) return back()->with('error', 'Kurir tidak ditemukan!');

        if ($kurir->status_aktif) {
            $bawaan = DB::table('pakets')->where('kurir_id', $kurir->id)->where('status_saat_ini', 'Dikirim')->count();
            if ($bawaan > 0) {
                return back()->with('error', 'Ditolak! Kurir masih membawa ' . $bawaan . ' paket berstatus Dikirim.');
            }
        }

        DB::table('users')->where('id', $kurir->id)->update([
            'status_aktif' => !$kurir->status_aktif,
            'updated_at'   => now()
        ]);

        return back()->with('pesan', 'Status kurir ' . $kurir->kode_kurir . ' berhasil diperbarui!');
    }

    // Reset password kurir jadi sementara (kurir12345) & wajib ganti saat login berikutnya (Butir 12)
    public function resetSandiKurir(Request $req)
    {
        if (session('role') != 'admin') abort(403);

        DB::table('users')->where('id', $req->kurir_id)->where('role', 'kurir')->update([
            'password'          => Hash::make('kurir12345'),
            'wajib_ganti_sandi' => true,
            'api_token'         => null,
            'updated_at'        => now()
        ]);

        return back()->with('pesan', 'Password kurir direset menjadi "kurir12345" (wajib ganti saat login APK).');
    }

    public function simpanPelanggan(Request $req)
    {
        if (session('role') != 'admin') abort(403);

        if (!ctype_digit($req->no_telepon) || strlen($req->no_telepon) < 10) {
            return back()->with('error', 'Nomor telepon pelanggan wajib angka minimal 10 digit!');
        }

        DB::table('pelanggans')->insert([
            'nama'       => $req->nama,
            'no_telepon' => $req->no_telepon,
            'alamat'     => $req->alamat,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('pesan', 'Data pelanggan baru berhasil ditambahkan!');
    }

    /**
     * 7. HALAMAN MANAJER (TARIF, LAPORAN PENGIRIMAN, PENDAPATAN ZONA & REKAP COD KURIR)
     * Sesuai Butir 9 & Opsional O3 (Performa Kurir).
     */
    public function halamanManajer(Request $req)
    {
        if (session('role') != 'manajer') abort(403, 'Akses khusus Manajer!');

        $tarifs = DB::table('tarif_zonas')->orderBy('zona')->get();
        $dari   = $req->dari;
        $sampai = $req->sampai;

        // Query dasar filter tanggal_masuk (Butir 9)
        $queryPaket = DB::table('pakets');
        if ($dari)   $queryPaket->whereDate('tanggal_masuk', '>=', $dari);
        if ($sampai) $queryPaket->whereDate('tanggal_masuk', '<=', $sampai);

        // Laporan 2A: Jumlah paket masuk dikelompokkan berdasarkan status saat ini
        $laporanStatus = (clone $queryPaket)
            ->select('status_saat_ini', DB::raw('COUNT(*) as total'))
            ->groupBy('status_saat_ini')
            ->get();

        // Laporan 2B: Pendapatan per zona (ongkos_kirim sudah terkunci snapshot saat input)
        $pendapatanZona = (clone $queryPaket)
            ->join('tarif_zonas', 'pakets.zona_id', '=', 'tarif_zonas.id')
            ->select(
                'tarif_zonas.zona',
                DB::raw('SUM(pakets.ongkos_kirim) as total_ongkir'),
                DB::raw('SUM(pakets.biaya_cod) as total_biaya_cod'),
                DB::raw('SUM(pakets.biaya_asuransi) as total_asuransi')
            )
            ->groupBy('tarif_zonas.zona')
            ->orderBy('tarif_zonas.zona')
            ->get();

        // Laporan 3: Rekap COD kumulatif (Terkirim) & Performa per Kurir (termasuk kurir nonaktif)
        $rekapKurir = DB::table('users')
            ->where('role', 'kurir')
            ->get()
            ->map(function ($k) {
                $k->cod_belum = DB::table('pakets')
                    ->where('kurir_id', $k->id)
                    ->where('is_cod', true)
                    ->where('status_saat_ini', 'Terkirim')
                    ->where('status_setoran_cod', 'belum')
                    ->sum('nilai_cod');

                $k->cod_sudah = DB::table('pakets')
                    ->where('kurir_id', $k->id)
                    ->where('is_cod', true)
                    ->where('status_saat_ini', 'Terkirim')
                    ->where('status_setoran_cod', 'sudah')
                    ->sum('nilai_cod');

                $k->jml_terkirim = DB::table('pakets')->where('kurir_id', $k->id)->where('status_saat_ini', 'Terkirim')->count();
                $k->jml_gagal    = DB::table('pakets')->where('kurir_id', $k->id)->where('status_saat_ini', 'Gagal Kirim')->count();
                return $k;
            });

        $pelanggans = DB::table('pelanggans')->orderBy('nama')->get();

        return view('manajer', compact('tarifs', 'dari', 'sampai', 'laporanStatus', 'pendapatanZona', 'rekapKurir', 'pelanggans'));
    }

    public function updateTarif(Request $req)
    {
        if (session('role') != 'manajer') abort(403);

        DB::table('tarif_zonas')->where('zona', 1)->update(['tarif_per_kg' => $req->zona_1, 'updated_at' => now()]);
        DB::table('tarif_zonas')->where('zona', 2)->update(['tarif_per_kg' => $req->zona_2, 'updated_at' => now()]);
        DB::table('tarif_zonas')->where('zona', 3)->update(['tarif_per_kg' => $req->zona_3, 'updated_at' => now()]);

        return back()->with('pesan', 'Tarif zona berhasil diperbarui (ongkir paket lama tetap memakai harga saat transaksi)!');
    }

    /**
     * 8. REST API LENGKAP UNTUK APK MOBILE KURIR (Butir 12, 13, 14)
     */
    private function cekAuthKurirApi(Request $req)
    {
        $token = $req->header('Authorization') ?? $req->bearerToken() ?? $req->input('token');
        $token = str_replace('Bearer ', '', (string) $token);
        if (!$token) return null;

        return DB::table('users')
            ->where('api_token', $token)
            ->where('role', 'kurir')
            ->where('status_aktif', true)
            ->first();
    }

    // API 1: Login Kurir dengan Kode Kurir & Password (Butir 12)
    public function apiLoginKurir(Request $req)
    {
        $kurir = DB::table('users')
            ->where('kode_kurir', strtoupper((string) $req->kode_kurir))
            ->where('role', 'kurir')
            ->first();

        if (!$kurir || !Hash::check($req->password, $kurir->password) || !$kurir->status_aktif) {
            return response()->json(['message' => 'Kode kurir atau password salah / akun nonaktif'], 401);
        }

        $token = bin2hex(random_bytes(20));
        DB::table('users')->where('id', $kurir->id)->update(['api_token' => $token]);

        return response()->json([
            'token'             => $token,
            'kode_kurir'        => $kurir->kode_kurir,
            'nama'              => $kurir->nama,
            'wajib_ganti_sandi' => (bool) $kurir->wajib_ganti_sandi
        ]);
    }

    // API 2: Ganti Password Kurir (Wajib saat login pertama / setelah reset Admin - Butir 12)
    public function apiGantiPassword(Request $req)
    {
        $kurir = $this->cekAuthKurirApi($req);
        if (!$kurir) return response()->json(['message' => 'Unauthorized'], 401);

        if (strlen((string) $req->password_baru) < 8) {
            return response()->json(['message' => 'Password baru minimal 8 karakter!'], 422);
        }

        DB::table('users')->where('id', $kurir->id)->update([
            'password'          => Hash::make($req->password_baru),
            'wajib_ganti_sandi' => false,
            'updated_at'        => now()
        ]);

        return response()->json(['message' => 'Password berhasil diperbarui!']);
    }

    // API 3: Daftar Tugas Pengantaran Kurir (Hanya status Dikirim milik kurir ybs - Butir 13)
    public function apiDaftarPaket(Request $req)
    {
        $kurir = $this->cekAuthKurirApi($req);
        if (!$kurir) return response()->json(['message' => 'Unauthorized'], 401);

        $pakets = DB::table('pakets')
            ->where('kurir_id', $kurir->id)
            ->where('status_saat_ini', 'Dikirim')
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json(['data' => $pakets]);
    }

    // API 4: Update Status Terkirim atau Gagal Kirim oleh Kurir (Butir 4, 5, 13)
    public function apiUpdateStatusPaket(Request $req)
    {
        $kurir = $this->cekAuthKurirApi($req);
        if (!$kurir) return response()->json(['message' => 'Unauthorized'], 401);

        // Kunci kepemilikan: pastikan paket benar-benar ditugaskan ke kurir yang login
        $paket = DB::table('pakets')
            ->where('id', $req->paket_id)
            ->where('kurir_id', $kurir->id)
            ->first();

        if (!$paket) {
            return response()->json(['message' => 'Akses ditolak! Paket bukan tugas Anda.'], 403);
        }
        if ($paket->status_saat_ini !== 'Dikirim') {
            return response()->json(['message' => 'Status paket sudah tidak aktif dikirim!'], 422);
        }

        $statusBaru = $req->status; // 'Terkirim' atau 'Gagal Kirim'
        $catatan    = trim((string) $req->catatan);

        if ($statusBaru === 'Terkirim') {
            DB::table('pakets')->where('id', $paket->id)->update([
                'status_saat_ini' => 'Terkirim',
                'updated_at'      => now()
            ]);
            DB::table('riwayat_statuses')->insert([
                'paket_id' => $paket->id,
                'user_id'  => $kurir->id,
                'status'   => 'Terkirim',
                'catatan'  => $catatan ?: 'Paket diterima langsung oleh penerima',
                'waktu'    => now()
            ]);
            return response()->json(['message' => 'Paket berhasil ditandai Terkirim!']);
        }

        if ($statusBaru === 'Gagal Kirim') {
            // Catatan wajib diisi untuk Gagal Kirim (Butir 13)
            if (empty($catatan)) {
                return response()->json(['message' => 'Catatan alasan gagal kirim wajib diisi!'], 422);
            }

            $gagalKe = $paket->gagal_kirim_count + 1;
            DB::table('pakets')->where('id', $paket->id)->update([
                'status_saat_ini'   => 'Gagal Kirim',
                'gagal_kirim_count' => $gagalKe,
                'updated_at'        => now()
            ]);
            DB::table('riwayat_statuses')->insert([
                'paket_id' => $paket->id,
                'user_id'  => $kurir->id,
                'status'   => 'Gagal Kirim',
                'catatan'  => "Gagal ke-{$gagalKe}: {$catatan}",
                'waktu'    => now()
            ]);
            return response()->json(['message' => "Status dicatat Gagal Kirim (ke-{$gagalKe})."]);
        }

        return response()->json(['message' => 'Status tidak valid!'], 422);
    }

    // API 5: Rekap Paket COD Terkirim & Total Uang COD Belum Disetor Kurir (Butir 14)
    public function apiRekapCod(Request $req)
    {
        $kurir = $this->cekAuthKurirApi($req);
        if (!$kurir) return response()->json(['message' => 'Unauthorized'], 401);

        $daftarCod = DB::table('pakets')
            ->where('kurir_id', $kurir->id)
            ->where('is_cod', true)
            ->where('status_saat_ini', 'Terkirim')
            ->orderBy('updated_at', 'desc')
            ->get();

        $totalBelumSetor = $daftarCod->where('status_setoran_cod', 'belum')->sum('nilai_cod');

        return response()->json([
            'total_belum_setor' => $totalBelumSetor,
            'daftar_paket_cod'  => $daftarCod->values()
        ]);
    }


    public function destroyPaket($id)
    {
        $p = \Illuminate\Support\Facades\DB::table('pakets')->where('id', $id)->first();
        if (!$p || !in_array($p->status_saat_ini, ['Diterima', 'Retur'])) {
            return back()->with('error', 'Hanya paket Diterima atau Retur yang dapat dihapus!');
        }
        \Illuminate\Support\Facades\DB::table('pakets')->where('id', $id)->delete();
        return back()->with('success', 'Data paket ' . $p->nomor_resi . ' berhasil dihapus!');
    }

    public function importCsv(\Illuminate\Http\Request $req)
    {
        $req->validate(['file_csv' => 'required|file']);
        $rows = \Database\Seeders\PanitiaCsvSeeder::bacaCsv($req->file('file_csv')->getRealPath());
        if (empty($rows)) return back()->with('error', 'File CSV kosong atau format header tidak sesuai!');
        $header = array_keys($rows[0]);
        $masuk = 0;
        $lewati = [];

        foreach ($rows as $idx => $r) {
            $baris = $idx + 2;
            if (in_array('kode', $header) && in_array('nama', $header)) {
                $kode = strtoupper($r['kode'] ?? '');
                if (empty($kode) || empty($r['nama'])) { $lewati[] = "Baris $baris: Data kurir tidak lengkap"; continue; }
                if (\Illuminate\Support\Facades\DB::table('users')->where('kode_kurir', $kode)->exists()) { $lewati[] = "Baris $baris: Kode kurir $kode duplikat"; continue; }
                \Illuminate\Support\Facades\DB::table('users')->insert([
                    'kode_kurir' => $kode, 'username' => strtolower($kode), 'nama' => ucwords(strtolower($r['nama'])),
                    'no_telepon' => \Database\Seeders\PanitiaCsvSeeder::normHp($r['telepon'] ?? ''),
                    'password' => \Illuminate\Support\Facades\Hash::make('kurir12345'), 'role' => 'kurir',
                    'status_aktif' => true, 'created_at' => now(), 'updated_at' => now()
                ]);
                $masuk++;
            } elseif (in_array('alamat', $header) && in_array('kota', $header)) {
                $hp = \Database\Seeders\PanitiaCsvSeeder::normHp($r['telepon'] ?? '');
                if (empty($r['nama']) || strlen($hp) < 9) { $lewati[] = "Baris $baris: Nama/telepon pelanggan tidak valid"; continue; }
                if (\Illuminate\Support\Facades\DB::table('pelanggans')->where('no_telepon', $hp)->exists()) { $lewati[] = "Baris $baris: No HP pelanggan $hp sudah terdaftar (duplikat)"; continue; }
                \Illuminate\Support\Facades\DB::table('pelanggans')->insert([
                    'nama' => ucwords(strtolower($r['nama'])), 'no_telepon' => $hp,
                    'alamat' => trim(($r['alamat'] ?? '') . ', ' . ($r['kota'] ?? ''), ', '),
                    'created_at' => now(), 'updated_at' => now()
                ]);
                $masuk++;
            } elseif (in_array('no_resi', $header)) {
                $resi = strtoupper($r['no_resi'] ?? '');
                $berat = (float) ($r['berat_kg'] ?? 0);
                $kodeK = strtoupper($r['kode_kurir'] ?? '');
                if (empty($resi) || $berat <= 0) { $lewati[] = "Baris $baris: Resi kosong atau berat <= 0"; continue; }
                if (\Illuminate\Support\Facades\DB::table('pakets')->where('nomor_resi', $resi)->exists()) { $lewati[] = "Baris $baris: Resi $resi duplikat"; continue; }
                $kurirId = null;
                if (!empty($kodeK)) {
                    $kurirId = \Illuminate\Support\Facades\DB::table('users')->where('role', 'kurir')->where('kode_kurir', $kodeK)->value('id');
                    if (!$kurirId) { $lewati[] = "Baris $baris ($resi): Kurir $kodeK tidak terdaftar"; continue; }
                }
                $pelId = \Illuminate\Support\Facades\DB::table('pelanggans')->value('id') ?? 1;
                $zonaId = \Database\Seeders\PanitiaCsvSeeder::deteksiZonaId($r['kota_tujuan'] ?? 'Bandung');
                $tarif = \Illuminate\Support\Facades\DB::table('tarif_zonas')->where('id', $zonaId)->value('tarif_per_kg') ?? 8000;
                $bulat = max(1, (int) ceil($berat));
                $layanan = ($r['layanan'] ?? 'Reguler') === 'Express' ? 'Express' : 'Reguler';
                $nilaiCod = (float) ($r['nilai_cod'] ?? 0);
                \Illuminate\Support\Facades\DB::table('pakets')->insert([
                    'nomor_resi' => $resi, 'pelanggan_id' => $pelId, 'kurir_id' => $kurirId, 'zona_id' => $zonaId,
                    'nama_penerima' => ucwords(strtolower($r['penerima'] ?? 'Penerima')),
                    'telepon_penerima' => \Database\Seeders\PanitiaCsvSeeder::normHp($r['telepon_penerima'] ?? '081200000001'),
                    'alamat_penerima' => 'Alamat ' . ($r['kota_tujuan'] ?? 'Bandung'), 'kota_tujuan' => $r['kota_tujuan'] ?? 'Bandung',
                    'berat_aktual' => $berat, 'berat_bulat_kg' => $bulat, 'layanan' => $layanan, 'tarif_snapshot' => $tarif,
                    'ongkos_kirim' => $bulat * $tarif * ($layanan === 'Express' ? 1.5 : 1),
                    'is_cod' => $nilaiCod > 0, 'nilai_cod' => $nilaiCod, 'biaya_cod' => $nilaiCod > 0 ? 2000 : 0,
                    'status_saat_ini' => $r['status'] ?? 'Diterima', 'tanggal_masuk' => now(), 'created_at' => now(), 'updated_at' => now()
                ]);
                $masuk++;
            } else {
                return back()->with('error', 'Format kolom CSV tidak dikenali!');
            }
        }
        $msg = "Impor CSV selesai: $masuk baris berhasil masuk, " . count($lewati) . " baris dilewati.";
        return back()->with('success', $msg)->with('csv_skipped', $lewati);
    }
}
