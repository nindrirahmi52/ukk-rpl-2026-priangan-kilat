@extends('layouts.app')
@section('content')
<div class="bg-forest py-4 border-top border-warning border-4 text-center">
    <span class="badge bg-gold mb-2">PRIANGAN KILAT EXPRESS</span>
    <h3 class="fw-bold text-white mb-3">Lacak Pengiriman Paket</h3>
    <form action="{{ url('/') }}" method="GET" class="d-flex justify-content-center gap-2 mx-auto" style="max-width: 620px;">
        <input type="text" name="resi" class="form-control form-control-lg fw-bold" placeholder="Masukkan Nomor Resi (Contoh: PKE-261110-0001)" value="{{ request('resi', 'PKE-261110-0001') }}">
        <button type="submit" class="btn btn-emerald px-4">Lacak Paket</button>
    </form>
</div>

<div class="container my-4">
    <div class="row g-4">
        <!-- Kolom Kiri: Hasil Lacak Resi Publik (Butir 4 & 7) -->
        <div class="col-md-7">
            <div class="card p-4 h-100">
                <div class="p-3 rounded mb-3 border border-success" style="background:#E9F2EC;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold small">NOMOR RESI: <span class="text-success">{{ $paket->nomor_resi ?? 'PKE-261110-0001' }}</span> &nbsp;|&nbsp; TUJUAN: {{ strtoupper($paket->kota_tujuan ?? 'GARUT') }} ({{ strtoupper($paket->layanan ?? 'EXPRESS') }})</div>
                            <div class="mt-1">Penerima: <strong>{{ $paket->nama_penerima ?? 'Budi Santoso' }}</strong> &nbsp;|&nbsp; No. Telepon: <strong class="text-success">{{ $telepon_samaran ?? '0812****789' }}</strong></div>
                        </div>
                        <span class="badge bg-info-subtle text-info-emphasis px-3 py-2">{{ strtoupper($paket->status_saat_ini ?? 'DIKIRIM') }}</span>
                    </div>
                </div>

                <h6 class="fw-bold mb-3">Riwayat Perjalanan Paket</h6>
                <table class="table align-middle">
                    <thead>
                        <tr><th>WAKTU</th><th>STATUS</th><th>KETERANGAN</th></tr>
                    </thead>
                    <tbody>
                        @forelse($riwayats ?? [] as $r)
                        <tr>
                            <td>{{ $r->waktu }}</td>
                            <td><span class="badge bg-success-subtle text-success">{{ $r->status }}</span></td>
                            <td>{{ $r->catatan }}</td>
                        </tr>
                        @empty
                        <tr><td>10 Nov 2026, 14:20</td><td><span class="badge bg-success-subtle text-success">Dikirim</span></td><td>Paket dibawa kurir menuju alamat penerima</td></tr>
                        <tr><td>10 Nov 2026, 11:05</td><td><span class="badge bg-danger-subtle text-danger">Gagal Kirim</span></td><td>Rumah kosong, pagar terkunci</td></tr>
                        <tr><td>09 Nov 2026, 16:10</td><td><span class="badge bg-warning-subtle text-warning-emphasis">Transit</span></td><td>Paket berada di ruang sortir Hub Bandung Raya</td></tr>
                        <tr><td>09 Nov 2026, 13:00</td><td><span class="badge bg-secondary-subtle text-secondary">Diterima</span></td><td>Paket diterima di loket Hub Bandung Raya</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Kolom Kanan: Login Petugas -->
        <div class="col-md-5">
            <div class="card p-4">
                <div class="text-center mb-3">
                    <span class="badge bg-gold mb-2">PORTAL INTERNAL</span>
                    <h4 class="fw-bold">Login Petugas</h4>
                </div>
                @if(session('error'))
                    <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
                @endif
                <form action="{{ url('/login') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Username</label>
                        <input type="text" name="username" class="form-control" value="admin_loket1" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Password</label>
                        <input type="password" name="password" class="form-control" value="admin12345" required>
                    </div>
                    <button type="submit" class="btn btn-emerald w-100 py-2">MASUK</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
