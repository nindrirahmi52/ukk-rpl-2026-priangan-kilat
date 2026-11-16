@extends('layouts.app')
@section('content')
<div class="sidebar">
    <div class="mb-4">
        <span class="badge bg-gold me-1">&nbsp;&nbsp;</span>
        <span class="fw-bold text-white">PRIANGAN KILAT</span>
        <div class="small text-white-50 mt-1">Panel Admin</div>
    </div>
    <a href="{{ url('/admin/input') }}" class="nav-link active">Input Paket Baru</a>
    <a href="{{ url('/admin/paket') }}" class="nav-link">Daftar Paket & Status</a>
    <a href="{{ url('/admin/cod-kurir') }}" class="nav-link">Setoran COD & Kurir</a>
    <div class="mt-auto">
        <a href="{{ url('/ganti-password') }}" class="btn btn-sm w-100 mb-2 text-white" style="background:#244B38;">Ubah Password</a>
        <a href="{{ url('/logout') }}" class="btn btn-sm btn-danger w-100 fw-bold">Keluar</a>
    </div>
</div>

<div class="main-content">
    <div class="row g-4">
        <!-- Form Input Paket -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-emerald d-flex justify-content-between align-items-center py-3">
                    <span class="fw-bold">Formulir Pengiriman Paket Baru</span>
                    <span class="badge bg-gold px-3 py-2">{{ $resi_otomatis ?? 'PKE-261110-0005' }}</span>
                </div>
                <div class="card-body p-4">
                    <form action="{{ url('/admin/paket/simpan') }}" method="POST" id="formPaket">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Pelanggan Pengirim</label>
                                <select name="pelanggan_id" class="form-select" required>
                                    @foreach($pelanggans ?? [] as $p)
                                        <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->no_telepon }})</option>
                                    @endforeach
                                    <option value="1">Toko Berkah (081322334455)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Nama Penerima</label>
                                <input type="text" name="nama_penerima" class="form-control" value="Siti Aminah" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">No. Telepon Penerima (Min. 10 Digit Angka)</label>
                                <input type="text" name="telepon_penerima" class="form-control border-success" pattern="^[0-9]{10,15}$" title="Wajib angka minimal 10 digit" value="081299887766" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Kota Tujuan</label>
                                <div class="input-group">
                                    <input type="text" name="kota_tujuan" id="kota_tujuan" class="form-control" value="Tasikmalaya" required>
                                    <button type="button" class="btn bg-forest" onclick="cekZonaApi()">Cek Zona</button>
                                </div>
                            </div>

                            <!-- Kotak Penentuan Zona / Fallback Manual (Butir 11) -->
                            <div class="col-12">
                                <div class="p-3 rounded border border-warning" style="background:#FFF3CD;">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold small text-warning-emphasis">Penentuan Zona Manual (Aktif bila Layanan Wilayah Tidak Tersedia):</div>
                                            <select name="zona_id" id="zona_id" class="form-select form-select-sm mt-1 fw-bold" onchange="hitungStruk()">
                                                <option value="1" data-tarif="8000">Zona 1 - Bandung Raya (Rp8.000/kg)</option>
                                                <option value="2" data-tarif="12000" selected>Zona 2 - Jawa Barat Lainnya (Rp12.000/kg)</option>
                                                <option value="3" data-tarif="20000">Zona 3 - Luar Jawa Barat (Rp20.000/kg)</option>
                                            </select>
                                            <input type="hidden" name="is_zona_manual" id="is_zona_manual" value="1">
                                        </div>
                                        <span class="badge bg-gold px-3 py-2" id="badge_zona">ZONA MANUAL</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold small">Alamat Lengkap Penerima</label>
                                <input type="text" name="alamat_penerima" class="form-control" value="Jl. Merdeka No. 45, Kec. Tarogong Kidul" required>
                            </div>

                            <!-- Berat Aktual & Opsional O1 Volumetrik -->
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Berat Aktual (kg)</label>
                                <input type="number" step="0.1" name="berat_aktual" id="berat_aktual" class="form-control fw-bold" value="2.3" oninput="hitungStruk()" required>
                            </div>
                            <div class="col-md-9">
                                <label class="form-label fw-semibold small">Dimensi Paket (P × L × T cm) — Volumetrik ÷ 6000</label>
                                <div class="row g-2">
                                    <div class="col-3"><input type="number" name="panjang_cm" id="p_cm" class="form-control border-warning" placeholder="P" value="40" oninput="hitungStruk()"></div>
                                    <div class="col-3"><input type="number" name="lebar_cm" id="l_cm" class="form-control border-warning" placeholder="L" value="30" oninput="hitungStruk()"></div>
                                    <div class="col-3"><input type="number" name="tinggi_cm" id="t_cm" class="form-control border-warning" placeholder="T" value="20" oninput="hitungStruk()"></div>
                                    <div class="col-3"><div class="p-2 rounded text-center fw-bold small bg-success-subtle text-success" id="lbl_berat_tagih">Berat Tagih: 4 kg</div></div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Jenis Layanan</label>
                                <select name="layanan" id="layanan" class="form-select fw-bold" onchange="hitungStruk()">
                                    <option value="Reguler">Reguler (Tarif Normal)</option>
                                    <option value="Express" selected>Express (+50%)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Nilai Tagihan COD (Rp) — Kosongkan jika Non-COD</label>
                                <input type="number" name="nilai_cod" id="nilai_cod" class="form-control fw-bold" value="150000" oninput="hitungStruk()">
                            </div>

                            <!-- Opsional O2 Asuransi -->
                            <div class="col-12">
                                <div class="p-2 px-3 rounded border border-success d-flex align-items-center gap-2" style="background:#E9F2EC;">
                                    <input type="checkbox" name="pakai_asuransi" id="pakai_asuransi" class="form-check-input mt-0" checked onchange="hitungStruk()">
                                    <label class="form-check-label fw-semibold small me-2" for="pakai_asuransi">Gunakan Asuransi Pengiriman (0,5% dari Nilai Barang):</label>
                                    <input type="number" name="nilai_barang" id="nilai_barang" class="form-control form-control-sm w-auto fw-bold" value="400000" oninput="hitungStruk()">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-emerald w-100 py-3 mt-4">SIMPAN TRANSAKSI & CETAK STRUK</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Panel Struk Kanan -->
        <div class="col-md-4">
            <div class="card bg-forest p-4 h-100">
                <span class="badge bg-gold align-self-start mb-2">RINGKASAN BIAYA</span>
                <h5 class="fw-bold mb-3">Struk Pembayaran Loket</h5>
                <hr class="border-secondary">
                <div class="d-flex justify-content-between mb-2 small"><span class="text-white-50">Tarif Zona / kg:</span><strong id="s_tarif">Rp 12.000</strong></div>
                <div class="d-flex justify-content-between mb-2 small"><span class="text-white-50">Berat Dibulatkan:</span><strong id="s_berat">4 kg</strong></div>
                <div class="d-flex justify-content-between mb-2 small"><span class="text-white-50">Ongkos Kirim Dasar:</span><strong id="s_dasar">Rp 48.000</strong></div>
                <div class="d-flex justify-content-between mb-2 small"><span class="text-white-50">Layanan Express (+50%):</span><strong class="text-warning" id="s_express">+ Rp 24.000</strong></div>
                <div class="d-flex justify-content-between mb-2 small"><span class="text-white-50">Biaya Layanan COD (2%):</span><strong id="s_biaya_cod">Rp 3.000</strong></div>
                <div class="d-flex justify-content-between mb-2 small"><span class="text-white-50">Biaya Asuransi (0,5%):</span><strong id="s_asuransi">Rp 2.000</strong></div>
                <hr class="border-secondary">
                <div class="small fw-bold text-warning">TOTAL BAYAR PENGIRIM:</div>
                <h2 class="fw-bold text-white mb-4" id="s_total">Rp 77.000</h2>

                <div class="p-3 rounded bg-emerald mt-2">
                    <div class="small fw-bold">Tagihan COD Penerima:</div>
                    <h4 class="fw-bold text-warning mb-0 mt-1" id="s_tagihan_cod">Rp 150.000</h4>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }

function cekZonaApi() {
    const kota = document.getElementById('kota_tujuan').value.trim().toLowerCase();
    const selZona = document.getElementById('zona_id');
    const isManual = document.getElementById('is_zona_manual');
    const box = selZona.closest('.rounded');
    const lbl = box.querySelector('.fw-bold.small');

    if (!kota) return alert('Isi kota tujuan dulu!');

    const z1 = ['bandung', 'cimahi', 'sumedang'];
    const z2 = ['tasikmalaya', 'garut', 'bogor', 'depok', 'bekasi', 'sukabumi', 'cianjur', 'cirebon', 'subang', 'karawang', 'ciamis', 'banjar', 'pangandaran'];
    const z3 = ['jakarta', 'tangerang', 'serang', 'semarang', 'yogyakarta', 'surabaya', 'malang', 'denpasar', 'medan', 'makassar'];

    let ketemu = '';
    if (z1.some(k => kota.includes(k))) ketemu = '1';
    else if (z2.some(k => kota.includes(k))) ketemu = '2';
    else if (z3.some(k => kota.includes(k))) ketemu = '3';

    if (ketemu !== '') {
        selZona.value = ketemu;
        isManual.value = '0';
        box.className = 'p-3 rounded border border-success';
        box.style.background = '#E8F5E9';
        lbl.className = 'fw-bold small text-success';
        lbl.innerText = 'Zona Otomatis Ditemukan:';
    } else {
        isManual.value = '1';
        box.className = 'p-3 rounded border border-warning';
        box.style.background = '#FFF3CD';
        lbl.className = 'fw-bold small text-warning-emphasis';
        lbl.innerText = 'Penentuan Zona Manual (Layanan Wilayah Tidak Tersedia):';
    }

    hitungStruk();
}

function hitungStruk() {
    const selZona = document.getElementById('zona_id');
    const tarif = parseFloat(selZona.options[selZona.selectedIndex].getAttribute('data-tarif')) || 8000;
    const aktual = parseFloat(document.getElementById('berat_aktual').value) || 0;
    const p = parseFloat(document.getElementById('p_cm').value) || 0;
    const l = parseFloat(document.getElementById('l_cm').value) || 0;
    const t = parseFloat(document.getElementById('t_cm').value) || 0;
    const vol = (p * l * t) / 6000.0;
    const beratBulat = Math.max(1, Math.ceil(Math.max(aktual, vol)));

    const isExpress = document.getElementById('layanan').value === 'Express';
    const dasar = beratBulat * tarif;
    const tambahanExpress = isExpress ? dasar * 0.5 : 0;
    const ongkir = dasar + tambahanExpress;

    const nilaiCod = parseFloat(document.getElementById('nilai_cod').value) || 0;
    const biayaCod = nilaiCod > 0 ? Math.max(2000, nilaiCod * 0.02) : 0;

    const pakaiAsuransi = document.getElementById('pakai_asuransi').checked;
    const nilaiBarang = parseFloat(document.getElementById('nilai_barang').value) || 0;
    const biayaAsuransi = pakaiAsuransi ? (nilaiBarang * 0.005) : 0;

    document.getElementById('lbl_berat_tagih').innerText = 'Berat Tagih: ' + beratBulat + ' kg';
    document.getElementById('s_tarif').innerText = rp(tarif);
    document.getElementById('s_berat').innerText = beratBulat + ' kg';
    document.getElementById('s_dasar').innerText = rp(dasar);
    document.getElementById('s_express').innerText = '+ ' + rp(tambahanExpress);
    document.getElementById('s_biaya_cod').innerText = rp(biayaCod);
    document.getElementById('s_asuransi').innerText = rp(biayaAsuransi);
    document.getElementById('s_total').innerText = rp(ongkir + biayaCod + biayaAsuransi);
    document.getElementById('s_tagihan_cod').innerText = rp(nilaiCod);
}

hitungStruk();
</script>
@endsection