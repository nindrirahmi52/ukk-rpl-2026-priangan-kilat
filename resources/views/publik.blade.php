@extends('layouts.app')
@section('content')
{{-- header hijau atas & form pencarian nomor resi tanpa perlu login --}}
<div class="bg-forest py-4 border-top border-warning border-4 text-center">
    <span class="badge bg-gold mb-2">PRIANGAN KILAT EXPRESS</span>
    <h3 class="fw-bold text-white mb-3">Lacak Pengiriman Paket</h3>
    <form action="{{ url('/') }}" method="GET" class="d-flex justify-content-center gap-2 mx-auto" style="max-width: 620px;">
        <input type="text" name="resi" class="form-control form-control-lg fw-bold" placeholder="Masukkan Nomor Resi (Contoh: PKE-261120-0001)" value="{{ request('resi') }}" required>
        <button type="submit" class="btn btn-emerald px-4">Lacak Paket</button>
    </form>
</div>

<div class="container my-4">
    <div class="row g-4">
        {{-- kolom kiri: hasil lacak resi publik (no hp udah disensor di controller biar aman) --}}
        <div class="col-md-7">
            <div class="card p-4 h-100">
                @if(request()->filled('resi'))
                    @if($paket)
                        {{-- kotak ringkasan info paket yang ketemu di database --}}
                        <div class="p-3 rounded mb-3 border border-success" style="background:#E9F2EC;">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold small">NOMOR RESI: <span class="text-success">{{ $paket->nomor_resi }}</span> &nbsp;|&nbsp; TUJUAN: {{ strtoupper($paket->kota_tujuan) }} ({{ strtoupper($paket->layanan) }})</div>
                                    <div class="mt-1">Penerima: <strong>{{ $paket->nama_penerima }}</strong> &nbsp;|&nbsp; No. Telepon: <strong class="text-success">{{ $telepon_samaran }}</strong></div>
                                </div>
                                <span class="badge bg-info-subtle text-info-emphasis px-3 py-2">{{ strtoupper($paket->status_saat_ini) }}</span>
                            </div>
                        </div>

                        {{-- tabel riwayat perubahan status dari tabel riwayat_statuses --}}
                        <h6 class="fw-bold mb-3">Riwayat Perjalanan Paket</h6>
                        <table class="table align-middle">
                            <thead>
                                <tr><th>WAKTU</th><th>STATUS</th><th>KETERANGAN</th></tr>
                            </thead>
                            <tbody>
                                @forelse($riwayats as $r)
                                    @php
                                        $badgeWarna = match($r->status) {
                                            'Terkirim'    => 'bg-success-subtle text-success',
                                            'Dikirim'     => 'bg-primary-subtle text-primary',
                                            'Gagal Kirim' => 'bg-danger-subtle text-danger',
                                            'Transit'     => 'bg-warning-subtle text-warning-emphasis',
                                            'Retur'       => 'bg-dark text-white',
                                            default       => 'bg-secondary-subtle text-secondary',
                                        };
                                    @endphp
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($r->waktu)->format('d M Y, H:i') }}</td>
                                        <td><span class="badge {{ $badgeWarna }}">{{ $r->status }}</span></td>
                                        <td>{{ $r->catatan }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">Belum ada catatan riwayat perjalanan untuk paket ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    @else
                        {{-- pesan kalo nomor resi yang diketik ga ada di database --}}
                        <div class="alert alert-danger mb-0">
                            Nomor resi <strong>{{ strtoupper(request('resi')) }}</strong> tidak ditemukan. Pastikan nomor resi yang dimasukkan sudah benar.
                        </div>
                    @endif
                @else
                    {{-- tampilan awal sebelum pelanggan nyari nomor resi --}}
                    <div class="text-center text-muted my-auto py-5">
                        <h6 class="fw-bold text-dark">Cek Status Pengiriman Anda</h6>
                        <p class="small mb-0">Masukkan nomor resi pada kolom pencarian di atas untuk melihat posisi dan riwayat perjalanan paket secara real-time.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- kolom kanan: form login internal buat admin loket sama manajer --}}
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