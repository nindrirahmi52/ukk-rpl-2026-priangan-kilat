<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EkspedisiController extends Controller
{
    // 1. HALAMAN PUBLIK CEK RESI & LOGIN (Butir 4 & 7)
    public function publik(Request $req)
    {
        $paket = null;
        $riwayats = [];
        $telepon_samaran = null;

        if ($req->filled('resi')) {
            $paket = DB::table('pakets')->where('nomor_resi', $req->resi)->first();
            if ($paket) {
                $hp = $paket->telepon_penerima;
                $telepon_samaran = substr($hp, 0, 4) . '****' . substr($hp, -3);
                $riwayats = DB::table('riwayat_statuses')
                    ->where('paket_id', $paket->id)
                    ->orderBy('waktu', 'desc')
                    ->get();
            }
        }
        return view('publik', compact('paket', 'riwayats', 'telepon_samaran'));
    }

    // 2. LOGIN & LOGOUT PETUGAS WEB
    public function login(Request $req)
    {
        $user = DB::table('users')->where('username', $req->username)->first();
        if (!$user || !Hash::check($req->password, $user->password)) {
            return back()->with('error', 'Username atau password salah!');
        }

        session([
            'user_id' => $user->id,
            'nama' => $user->nama,
            'role' => $user->role
        ]);

        return $user->role == 'manajer' ? redirect('/manajer') : redirect('/admin/input');
    }

    public function logout()
    {
        session()->flush();
        return redirect('/');
    }

    // 3. HALAMAN FORM INPUT PAKET BARU (Butir 1)
    public function formInput()
    {
        if (session('role') != 'admin') abort(403, 'Akses khusus Admin!');
        $pelanggans = DB::table('pelanggans')->get();
        $resi_otomatis = $this->buatResiHarian();
        return view('admin_input', compact('pelanggans', 'resi_otomatis'));
    }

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

    // 4. SIMPAN TRANSAKSI PAKET BARU (Butir Inti 2, 1, 8, 11 + O1 & O2)
    public function simpanPaket(Request $req)
    {
        if (session('role') != 'admin') abort(403);

        if (!ctype_digit($req->telepon_penerima) || strlen($req->telepon_penerima) < 10) {
            return back()->with('error', 'Nomor telepon wajib angka minimal 10 digit!');
        }

        $zona = DB::table('tarif_zonas')->where('zona', $req->zona_id)->first();
        $tarif_per_kg = $zona ? $zona->tarif_per_kg : 8000;

        // Hitung berat volumetrik P x L x T / 6000 (Opsional O1)
        $berat_vol = (($req->panjang_cm ?? 0) * ($req->lebar_cm ?? 0) * ($req->tinggi_cm ?? 0)) / 6000;
        $berat_pakai = max($req->berat_aktual, $berat_vol);
        $berat_bulat = max(1, (int) ceil($berat_pakai));

        // Hitung ongkir & kunci harga (Butir Inti 2)
        $ongkir = $berat_bulat * $tarif_per_kg;
        if ($req->layanan == 'Express') {
            $ongkir = $ongkir + ($ongkir * 0.5);
        }

        // Hitung biaya COD 2% min Rp2.000 (Butir 8)
        $nilai_cod = (float) ($req->nilai_cod ?? 0);
        $is_cod = $nilai_cod > 0;
        $biaya_cod = $is_cod ? max(2000, $nilai_cod * 0.02) : 0;

        // Hitung asuransi 0,5% (Opsional O2)
        $pakai_asuransi = $req->has('pakai_asuransi');
        $nilai_barang = (float) ($req->nilai_barang ?? 0);
        $biaya_asuransi = $pakai_asuransi ? ($nilai_barang * 0.005) : 0;

        $resi = $this->buatResiHarian();

        $paket_id = DB::table('pakets')->insertGetId([
            'nomor_resi' => $resi,
            'pelanggan_id' => $req->pelanggan_id,
            'zona_id' => $zona->id,
            'nama_penerima' => $req->nama_penerima,
            'telepon_penerima' => $req->telepon_penerima,
            'alamat_penerima' => $req->alamat_penerima,
            'kota_tujuan' => $req->kota_tujuan,
            'is_zona_manual' => $req->is_zona_manual ? true : false,
            'berat_aktual' => $req->berat_aktual,
            'panjang_cm' => $req->panjang_cm ?? 0,
            'lebar_cm' => $req->lebar_cm ?? 0,
            'tinggi_cm' => $req->tinggi_cm ?? 0,
            'berat_bulat_kg' => $berat_bulat,
            'layanan' => $req->layanan,
            'tarif_snapshot' => $tarif_per_kg,
            'ongkos_kirim' => $ongkir,
            'is_cod' => $is_cod,
            'nilai_cod' => $nilai_cod,
            'biaya_cod' => $biaya_cod,
            'status_setoran_cod' => 'belum',
            'pakai_asuransi' => $pakai_asuransi,
            'nilai_barang' => $nilai_barang,
            'biaya_asuransi' => $biaya_asuransi,
            'status_saat_ini' => 'Diterima',
            'gagal_kirim_count' => 0,
            'tanggal_masuk' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('riwayat_statuses')->insert([
            'paket_id' => $paket_id,
            'user_id' => session('user_id'),
            'status' => 'Diterima',
            'catatan' => 'Paket diterima di loket Hub Bandung Raya',
            'waktu' => now(),
        ]);

        return redirect('/admin/paket')->with('pesan', 'Paket berhasil disimpan: ' . $resi);
    }

    // 5. HALAMAN DAFTAR PAKET & UBAH STATUS BERJENJANG (Butir Inti 3, 5, 6 + O4)
    public function daftarPaket()
    {
        if (session('role') != 'admin') abort(403);
        $jml_tertahan = DB::table('pakets')->where('status_saat_ini', 'Transit')
            ->where('updated_at', '<=', now()->subDays(3))->count();
        $jml_dikirim = DB::table('pakets')->where('status_saat_ini', 'Dikirim')->count();
        $jml_verifikasi = DB::table('pakets')->where('perlu_verifikasi', true)->count();

        return view('admin_paket', compact('jml_tertahan', 'jml_dikirim', 'jml_verifikasi'));
    }

    public function ubahStatus(Request $req)
    {
        if (session('role') != 'admin') abort(403);
        $paket = DB::table('pakets')->where('id', $req->paket_id)->first();
        if (!$paket) return back()->with('error', 'Paket tidak ditemukan!');

        if (in_array($paket->status_saat_ini, ['Terkirim', 'Retur'])) {
            return back()->with('error', 'Status Terkirim atau Retur sudah final!');
        }

        if ($req->aksi == 'ke_transit' && $paket->status_saat_ini == 'Diterima') {
            DB::table('pakets')->where('id', $paket->id)->update(['status_saat_ini' => 'Transit', 'updated_at' => now()]);
            DB::table('riwayat_statuses')->insert([
                'paket_id' => $paket->id,
                'user_id' => session('user_id'),
                'status' => 'Transit',
                'catatan' => 'Paket berada di ruang sortir Hub Bandung Raya',
                'waktu' => now(),
            ]);
            return back()->with('pesan', 'Status diubah ke Transit!');
        }

        if ($req->aksi == 'tugaskan_kurir' && in_array($paket->status_saat_ini, ['Transit', 'Gagal Kirim'])) {
            if ($paket->status_saat_ini == 'Gagal Kirim' && $paket->gagal_kirim_count >= 2) {
                return back()->with('error', 'Sudah gagal 2x, hanya boleh diproses Retur!');
            }
            $kurir = DB::table('users')->where('id', $req->kurir_id)->where('status_aktif', true)->first();
            if (!$kurir) return back()->with('error', 'Kurir tidak aktif!');

            $beban = DB::table('pakets')->where('kurir_id', $kurir->id)->where('status_saat_ini', 'Dikirim')->count();
            if ($beban >= 20) {
                return back()->with('error', 'Ditolak! Kurir sudah membawa 20 paket aktif.');
            }

            DB::table('pakets')->where('id', $paket->id)->update(['kurir_id' => $kurir->id, 'status_saat_ini' => 'Dikirim', 'updated_at' => now()]);
            DB::table('riwayat_statuses')->insert([
                'paket_id' => $paket->id,
                'user_id' => session('user_id'),
                'status' => 'Dikirim',
                'catatan' => 'Ditugaskan ke kurir ' . $kurir->kode_kurir,
                'waktu' => now(),
            ]);
            return back()->with('pesan', 'Paket ditugaskan ke ' . $kurir->kode_kurir);
        }

        if ($req->aksi == 'ke_retur' && $paket->status_saat_ini == 'Gagal Kirim' && $paket->gagal_kirim_count >= 2) {
            DB::table('pakets')->where('id', $paket->id)->update(['status_saat_ini' => 'Retur', 'updated_at' => now()]);
            DB::table('riwayat_statuses')->insert([
                'paket_id' => $paket->id,
                'user_id' => session('user_id'),
                'status' => 'Retur',
                'catatan' => 'Dikembalikan ke pengirim setelah 2x gagal kirim',
                'waktu' => now(),
            ]);
            return back()->with('pesan', 'Paket berhasil diretur!');
        }

        return back()->with('error', 'Tidak boleh loncat status!');
    }

    // 6. HALAMAN SETORAN COD & KELOLA KURIR (Butir 8 & 12)
    public function halamanCodKurir()
    {
        if (session('role') != 'admin') abort(403);
        return view('admin_cod_kurir');
    }

    public function simpanKurir(Request $req)
    {
        if (session('role') != 'admin') abort(403);
        if (!ctype_digit($req->no_telepon) || strlen($req->no_telepon) < 10 || strlen($req->password_awal) < 8) {
            return back()->with('error', 'Telepon min 10 angka & password min 8 karakter!');
        }
        DB::table('users')->insert([
            'kode_kurir' => strtoupper($req->kode_kurir),
            'username' => strtolower($req->kode_kurir),
            'nama' => $req->nama,
            'no_telepon' => $req->no_telepon,
            'password' => Hash::make($req->password_awal),
            'role' => 'kurir',
            'status_aktif' => true,
            'wajib_ganti_sandi' => true,
            'created_at' => now(),
        ]);
        return back()->with('pesan', 'Akun kurir baru berhasil dibuat!');
    }

    // 7. HALAMAN MANAJER TARIF & LAPORAN (Butir 9)
    public function halamanManajer()
    {
        if (session('role') != 'manajer') abort(403, 'Akses khusus Manajer!');
        return view('manajer');
    }

    public function updateTarif(Request $req)
    {
        if (session('role') != 'manajer') abort(403);
        DB::table('tarif_zonas')->where('zona', 1)->update(['tarif_per_kg' => $req->zona_1]);
        DB::table('tarif_zonas')->where('zona', 2)->update(['tarif_per_kg' => $req->zona_2]);
        DB::table('tarif_zonas')->where('zona', 3)->update(['tarif_per_kg' => $req->zona_3]);
        return back()->with('pesan', 'Tarif zona berhasil diperbarui (paket lama tidak berubah)!');
    }

    // 8. REST API UNTUK APK IONIC KURIR (Butir 12, 13, 14)
    public function apiLoginKurir(Request $req)
    {
        $kurir = DB::table('users')->where('kode_kurir', $req->kode_kurir)->where('role', 'kurir')->first();
        if (!$kurir || !Hash::check($req->password, $kurir->password) || !$kurir->status_aktif) {
            return response()->json(['message' => 'Kode kurir atau password salah / nonaktif'], 401);
        }
        $token = bin2hex(random_bytes(20));
        DB::table('users')->where('id', $kurir->id)->update(['api_token' => $token]);
        return response()->json([
            'token' => $token,
            'kode_kurir' => $kurir->kode_kurir,
            'nama' => $kurir->nama,
            'wajib_ganti_sandi' => (bool) $kurir->wajib_ganti_sandi
        ]);
    }
}