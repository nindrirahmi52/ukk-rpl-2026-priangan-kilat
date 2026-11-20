<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

class EkspedisiController extends Controller
{
    // 1. halaman publik buat cek resi tanpa login
    // no hp penerima disensor di backend biar ga bocor utuh ke browser
    public function publik(Request $req)
    {
        $paket = null;
        $riwayats = [];$telepon_samaran = null;

        if ($req->filled('resi')) {
            // cari paket sesuai nomor resi yang diinput
            $paket = DB::table('pakets')->where('nomor_resi',$req->resi)->first();

            if ($paket) {
                // ambil 4 angka depan sama 3 angka belakang aja, tengahnya dibintangin
                $hp =$paket->telepon_penerima;
                $telepon_samaran = substr($hp, 0, 4) . '****' . substr($hp, -3);

                // ambil riwayat status diurutin dari yang paling baru
                $riwayats = DB::table('riwayat_statuses')
                    ->where('paket_id', $paket->id)
                    ->orderBy('waktu', 'desc')
                    ->get();
            }
        }

        return view('publik', compact('paket', 'riwayats', 'telepon_samaran'));
    }

    // 2. proses login & logout buat admin loket sama manajer
    public function login(Request $req)
    {
        $user = DB::table('users')->where('username',$req->username)->first();

        // cek user ada atau password cocok sama hash di db
        if (!$user || !Hash::check($req->password,$user->password)) {
            return back()->with('error', 'Username atau password salah!');
        }

        // simpen data login ke session
        session([
            'user_id' => $user->id,
            'nama'    => $user->nama,
            'role'    => $user->role
        ]);

        // lempar ke dashboard masing-masing sesuai role
        return $user->role == 'manajer' ? redirect('/manajer') : redirect('/admin/input');
    }

    public function logout()
    {
        session()->flush();
        return redirect('/');
    }

    // 3. nampilin form input paket baru (khusus admin)
    public function formInput()
    {
        // jaga-jaga kalo manajer atau tamu tembak url langsung
        if (session('role') != 'admin') abort(403, 'Akses khusus Admin!');

        $pelanggans = DB::table('pelanggans')->get();
        $resi_otomatis =$this->buatResiHarian();

        return view('admin_input', compact('pelanggans', 'resi_otomatis'));
    }

    // bikin nomor resi otomatis format PKE-YYMMDD-0001
    // kalo ganti hari otomatis ngulang lagi dari 0001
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

    // nembak api pusat wilayah buat cek zona otomatis
    // kalo api mati / timeout / kota ga ketemu, otomatis fallback pake pilihan manual admin biar ga error
    private function cekZonaDariApi($kotaTujuan,$zonaPilihanAdmin)
    {
        try {
            $response = Http::timeout(3)->withHeaders([
                'X-API-Key' => env('LAYANAN_API_KEY')
            ])->get(env('LAYANAN_URL') . '/wilayah', [
                'kota' => $kotaTujuan
            ]);

            if ($response->successful() &&$response->json('zona') !== null) {
                return [
                    'zona_angka' => (int) $response->json('zona'),
                    'is_manual'  => false
                ];
            }
        } catch (\Exception $e) {
            // biarin lanjut ke fallback manual kalo koneksi gagal
        }

        return [
            'zona_angka' => (int) $zonaPilihanAdmin,
            'is_manual'  => true
        ];
    }

    // 4. simpan transaksi paket baru ke database
    public function simpanPaket(Request $req)
    {
        if (session('role') != 'admin') abort(403);

        // pastiin no hp angka semua & minimal 10 digit
        if (!ctype_digit($req->telepon_penerima) || strlen($req->telepon_penerima) < 10) {
            return back()->with('error', 'Nomor telepon wajib angka minimal 10 digit!');
        }

        // cek tarif per kg sesuai zona tujuan
        $hasilZona = $this->cekZonaDariApi($req->kota_tujuan, $req->zona_id);$zona = DB::table('tarif_zonas')->where('zona', $hasilZona['zona_angka'])->first();$tarif_per_kg = $zona ? $zona->tarif_per_kg : 8000;

        // rumus berat volumetrik: (p * l * t) / 6000
        $berat_vol = (($req->panjang_cm ?? 0) * ($req->lebar_cm ?? 0) * ($req->tinggi_cm ?? 0)) / 6000;

        // bandingin berat asli sama berat volumetrik, ambil yang paling gede terus bulatin ke atas (min 1 kg)
        $berat_pakai = max($req->berat_aktual,$berat_vol);
        $berat_bulat = max(1, (int) ceil($berat_pakai));

        // hitung ongkir dasar, kalo express tambah 50%
        $ongkir = $berat_bulat * $tarif_per_kg;
        if ($req->layanan == 'Express') {$ongkir = $ongkir + ($ongkir * 0.5);
        }

        // biaya cod 2% dari nilai barang, minimal 2000
        $nilai_cod = (float) ($req->nilai_cod ?? 0);
        $is_cod =$nilai_cod > 0;
        $biaya_cod = $is_cod ? max(2000, $nilai_cod * 0.02) : 0;

        // asuransi opsional 0,5% dari nilai barang
        $pakai_asuransi =$req->has('pakai_asuransi');
        $nilai_barang = (float) ($req->nilai_barang ?? 0);
        $biaya_asuransi = $pakai_asuransi ? ($nilai_barang * 0.005) : 0;

        $resi =$this->buatResiHarian();

        // kunci tarif_snapshot di sini biar kalo besok manajer ubah harga zona, transaksi lama ga ikut berubah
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

        // catat log status pertama kali masuk loket
        DB::table('riwayat_statuses')->insert([
            'paket_id' => $paket_id,
            'user_id'  => session('user_id'),
            'status'   => 'Diterima',
            'catatan'  => 'Paket diterima di loket Hub Bandung Raya',
            'waktu'    => now(),
        ]);

        return redirect('/admin/paket')->with('pesan', 'Paket berhasil disimpan: ' . $resi);
    }

    // 5. daftar semua paket & atur perpindahan status berjenjang
    public function daftarPaket()
    {
        if (session('role') != 'admin') abort(403);

        // itung angka buat card ringkasan di atas tabel
        $jml_tertahan   = DB::table('pakets')->where('status_saat_ini', 'Transit')
                            ->where('updated_at', '<=', now()->subDays(3))->count();
        $jml_dikirim    = DB::table('pakets')->where('status_saat_ini', 'Dikirim')->count();$jml_verifikasi = DB::table('pakets')->where('perlu_verifikasi', true)->count();

        // join ke tabel users & tarif_zonas biar nama kurir sama zonanya muncul
        $pakets = DB::table('pakets')
            ->leftJoin('users', 'pakets.kurir_id', '=', 'users.id')
            ->leftJoin('tarif_zonas', 'pakets.zona_id', '=', 'tarif_zonas.id')
            ->select('pakets.*', 'users.kode_kurir', 'users.nama as nama_kurir', 'tarif_zonas.zona as angka_zona')
            ->orderBy('pakets.id', 'desc')
            ->get();

        // ambil kurir yang aktif + hitung berapa paket yang lagi dia bawa sekarang
        $kurirs = DB::table('users')
            ->where('role', 'kurir')
            ->where('status_aktif', true)
            ->get()
            ->map(function ($k) {$k->beban_aktif = DB::table('pakets')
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

        $paket = DB::table('pakets')->where('id',$req->paket_id)->first();
        if (!$paket) return back()->with('error', 'Paket tidak ditemukan!');

        // kalo udah terkirim atau retur ga boleh diutak-atik lagi
        if (in_array($paket->status_saat_ini, ['Terkirim', 'Retur'])) {
            return back()->with('error', 'Status Terkirim atau Retur sudah final!');
        }
// tahap 1: dari Diterima pindah ke Transit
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

        // tahap 2: dari Transit atau Gagal Kirim (< 2x) tugaskan ke kurir -> Dikirim
        if ($req->aksi == 'tugaskan_kurir' && in_array($paket->status_saat_ini, ['Transit', 'Gagal Kirim'])) {
            // kalo udah gagal 2x ga boleh dikirim ulang, harus retur
            if ($paket->status_saat_ini == 'Gagal Kirim' && $paket->gagal_kirim_count >= 2) {
                return back()->with('error', 'Sudah gagal 2x, hanya boleh diproses Retur!');
            }

            $kurir = DB::table('users')->where('id', $req->kurir_id)->where('status_aktif', true)->first();
            if (!$kurir) return back()->with('error', 'Kurir tidak ditemukan atau sedang nonaktif!');

            // cek kuota kurir maksimal cuma boleh bawa 20 paket aktif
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

        // tahap 3: kalo udah gagal kirim >= 2x baru bisa diproses Retur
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

        // tolak kalo statusnya loncat ga sesuai urutan
        return back()->with('error', 'Tidak boleh loncat status!');
    }

    // 6. halaman kelola setoran cod, kurir, sama pelanggan
    public function halamanCodKurir()
    {
        if (session('role') != 'admin') abort(403);

        // ambil daftar paket cod aja
        $paketCod = DB::table('pakets')
            ->leftJoin('users', 'pakets.kurir_id', '=', 'users.id')
            ->where('pakets.is_cod', true)
            ->select('pakets.*', 'users.kode_kurir', 'users.nama as nama_kurir')
            ->orderBy('pakets.id', 'desc')
            ->get();

        // list semua kurir + total paket aktif yang lagi dibawa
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

    // tandain uang cod udah disetor kurir ke loket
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

    // aktifin / nonaktifin kurir (kalo masih bawa paket dikirim, gaboleh dinonaktifin)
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

    // reset password kurir balik ke default & paksa ganti pas login di apk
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

    // 7. dashboard manajer (laporan pendapatan per zona, filter tanggal, rekap cod kurir, ubah tarif)
    public function halamanManajer(Request $req)
    {
        if (session('role') != 'manajer') abort(403, 'Akses khusus Manajer!');

        $tarifs = DB::table('tarif_zonas')->orderBy('zona')->get();
        $dari   = $req->dari;
        $sampai = $req->sampai;

        // filter berdasarkan tanggal masuk kalo diisi
        $queryPaket = DB::table('pakets');
        if ($dari)   $queryPaket->whereDate('tanggal_masuk', '>=', $dari);
        if ($sampai) $queryPaket->whereDate('tanggal_masuk', '<=', $sampai);

        // hitung total paket per status
        $laporanStatus = (clone $queryPaket)
            ->select('status_saat_ini', DB::raw('COUNT(*) as total'))
            ->groupBy('status_saat_ini')
            ->get();

        // hitung total pendapatan ongkir, biaya cod, sama asuransi per zona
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

        // rekap uang cod yang belum & sudah disetor per kurir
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

    // 8. rest api json buat aplikasi mobile kurir (ionic)
    // ngecek bearer token dari header request sebelum ngasih akses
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

    // api login kurir, balikin token random buat disimpen di localStorage apk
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

    // api ganti password dari halaman profil kurir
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

    // api ambil daftar paket tugas kurir (cuma yang statusnya Dikirim)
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

    // api update status paket di lapangan (Terkirim atau Gagal Kirim)
    public function apiUpdateStatusPaket(Request $req)
    {
        $kurir = $this->cekAuthKurirApi($req);
        if (!$kurir) return response()->json(['message' => 'Unauthorized'], 401);

        // pastiin paket ini emang tugasnya kurir yang lagi login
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

        $statusBaru = $req->status;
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
            // kalo gagal kirim wajib isi alasan biar jelas di riwayat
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

    // api cek rekap uang cod yang dibawa kurir & belum disetor ke loket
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

    // 9. hapus data paket (cuma dibolehin kalo statusnya masih Diterima atau udah Retur)
    public function destroyPaket($id)
    {
        $p = DB::table('pakets')->where('id', $id)->first();

        if (!$p || !in_array($p->status_saat_ini, ['Diterima', 'Retur'])) {
            return back()->with('error', 'Hanya paket Diterima atau Retur yang dapat dihapus!');
        }

        DB::table('pakets')->where('id', $id)->delete();
        return back()->with('success', 'Data paket ' . $p->nomor_resi . ' berhasil dihapus!');
    }

    // 10. fitur upload & impor file csv (otomatis deteksi csv kurir, pelanggan, atau paket)
    // kalo ada baris yang duplikat atau kurirnya ga valid langsung dilewatin biar ga error 500
    public function importCsv(Request $req)
    {
        $req->validate(['file_csv' => 'required|file']);

        $rows = \Database\Seeders\PanitiaCsvSeeder::bacaCsv($req->file('file_csv')->getRealPath());
        if (empty($rows)) return back()->with('error', 'File CSV kosong atau format header tidak sesuai!');

        $header = array_keys($rows[0]);
        $masuk = 0;
        $lewati = [];

        foreach ($rows as $idx => $r) {
            $baris = $idx + 2;

            // cek kalo header csv-nya format data kurir
            if (in_array('kode', $header) && in_array('nama', $header)) {
                $kode = strtoupper($r['kode'] ?? '');
                if (empty($kode) || empty($r['nama'])) {
                    $lewati[] = "Baris $baris: Data kurir tidak lengkap";
                    continue;
                }
                if (DB::table('users')->where('kode_kurir', $kode)->exists()) {
                    $lewati[] = "Baris $baris: Kode kurir $kode duplikat";
                    continue;
                }

                DB::table('users')->insert([
                    'kode_kurir'   => $kode,
                    'username'     => strtolower($kode),
                    'nama'         => ucwords(strtolower($r['nama'])),
                    'no_telepon'   => \Database\Seeders\PanitiaCsvSeeder::normHp($r['telepon'] ?? ''),
                    'password'     => Hash::make('kurir12345'),
                    'role'         => 'kurir',
                    'status_aktif' => true,
                    'created_at'   => now(),
                    'updated_at'   => now()
                ]);
                $masuk++;

            // cek kalo header csv-nya format data pelanggan
            } elseif (in_array('alamat', $header) && in_array('kota', $header)) {
                $hp = \Database\Seeders\PanitiaCsvSeeder::normHp($r['telepon'] ?? '');
                if (empty($r['nama']) || strlen($hp) < 9) {
                    $lewati[] = "Baris $baris: Nama/telepon pelanggan tidak valid";
                    continue;
                }
                if (DB::table('pelanggans')->where('no_telepon', $hp)->exists()) {
                    $lewati[] = "Baris $baris: No HP pelanggan $hp sudah terdaftar (duplikat)";
                    continue;
                }

                DB::table('pelanggans')->insert([
                    'nama'       => ucwords(strtolower($r['nama'])),
                    'no_telepon' => $hp,
                    'alamat'     => trim(($r['alamat'] ?? '') . ', ' . ($r['kota'] ?? ''), ', '),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                $masuk++;

            // cek kalo header csv-nya format data paket
            } elseif (in_array('no_resi', $header)) {
                $resi = strtoupper($r['no_resi'] ?? '');
                $berat = (float) ($r['berat_kg'] ?? 0);
                $kodeK = strtoupper($r['kode_kurir'] ?? '');

                if (empty($resi) || $berat <= 0) {
                    $lewati[] = "Baris $baris: Resi kosong atau berat <= 0";
                    continue;
                }
                if (DB::table('pakets')->where('nomor_resi', $resi)->exists()) {
                    $lewati[] = "Baris $baris: Resi $resi duplikat";
                    continue;
                }

                // pastiin kode kurir terdaftar di db sebelum dimasukin
                $kurirId = null;
                if (!empty($kodeK)) {
                    $kurirId = DB::table('users')->where('role', 'kurir')->where('kode_kurir', $kodeK)->value('id');
                    if (!$kurirId) {
                        $lewati[] = "Baris $baris ($resi): Kurir $kodeK tidak terdaftar";
                        continue;
                    }
                }

                $pelId = DB::table('pelanggans')->value('id') ?? 1;
                $zonaId = \Database\Seeders\PanitiaCsvSeeder::deteksiZonaId($r['kota_tujuan'] ?? 'Bandung');
                $tarif = DB::table('tarif_zonas')->where('id', $zonaId)->value('tarif_per_kg') ?? 8000;
                $bulat = max(1, (int) ceil($berat));
                $layanan = ($r['layanan'] ?? 'Reguler') === 'Express' ? 'Express' : 'Reguler';
                $nilaiCod = (float) ($r['nilai_cod'] ?? 0);

                DB::table('pakets')->insert([
                    'nomor_resi'       => $resi,
                    'pelanggan_id'     => $pelId,
                    'kurir_id'         => $kurirId,
                    'zona_id'          => $zonaId,
                    'nama_penerima'    => ucwords(strtolower($r['penerima'] ?? 'Penerima')),
                    'telepon_penerima' => \Database\Seeders\PanitiaCsvSeeder::normHp($r['telepon_penerima'] ?? '081200000001'),
                    'alamat_penerima'  => 'Alamat ' . ($r['kota_tujuan'] ?? 'Bandung'),
                    'kota_tujuan'      => $r['kota_tujuan'] ?? 'Bandung',
                    'berat_aktual'     => $berat,
                    'berat_bulat_kg'   => $bulat,
                    'layanan'          => $layanan,
                    'tarif_snapshot'   => $tarif,
                    'ongkos_kirim'     => $bulat * $tarif * ($layanan === 'Express' ? 1.5 : 1),
                    'is_cod'           => $nilaiCod > 0,
                    'nilai_cod'        => $nilaiCod,
                    'biaya_cod'        => $nilaiCod > 0 ? 2000 : 0,
                    'status_saat_ini'  => $r['status'] ?? 'Diterima',
                    'tanggal_masuk'    => now(),
                    'created_at'       => now(),
                    'updated_at'       => now()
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