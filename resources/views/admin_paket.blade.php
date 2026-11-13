@extends('layouts.app')
@section('content')
<div class="sidebar">
    <div class="mb-4">
        <span class="badge bg-gold me-1">&nbsp;&nbsp;</span>
        <span class="fw-bold text-white">PRIANGAN KILAT</span>
        <div class="small text-white-50 mt-1">Panel Admin</div>
    </div>
    <a href="{{ url('/admin/input') }}" class="nav-link">Input Paket Baru</a>
    <a href="{{ url('/admin/paket') }}" class="nav-link active">Daftar Paket & Status</a>
    <a href="{{ url('/admin/cod-kurir') }}" class="nav-link">Setoran COD & Kurir</a>
    <div class="mt-auto">
        <a href="{{ url('/ganti-password') }}" class="btn btn-sm w-100 mb-2 text-white" style="background:#244B38;">Ubah Password</a>
        <a href="{{ url('/logout') }}" class="btn btn-sm btn-danger w-100 fw-bold">Keluar</a>
    </div>
</div>

<div class="main-content">
    <!-- 3 Kartu Ringkasan Atas -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card p-3 border-start border-danger border-4">
                <div class="small text-muted fw-semibold">TERTAHAN > 3 HARI DI TRANSIT</div>
                <h4 class="fw-bold text-danger mb-0 mt-1">{{ $jml_tertahan ?? 2 }} Paket</h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 border-start border-success border-4">
                <div class="small text-muted fw-semibold">PAKET SEDANG DIKIRIM KURIR</div>
                <h4 class="fw-bold text-success mb-0 mt-1">{{ $jml_dikirim ?? 34 }} Paket Aktif</h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 border-start border-warning border-4">
                <div class="small text-muted fw-semibold">DATA BERAT BELUM LENGKAP</div>
                <h4 class="fw-bold text-warning-emphasis mb-0 mt-1">{{ $jml_verifikasi ?? 3 }} Perlu Verifikasi</h4>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Paket -->
    <div class="card p-4">
        <form action="{{ url('/admin/paket') }}" method="GET" class="row g-2 mb-3">
            <div class="col-md-5">
                <input type="text" name="cari" class="form-control" placeholder="Cari Nomor Resi / Nama Penerima..." value="{{ request('cari') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="Diterima">Diterima</option>
                    <option value="Transit">Transit</option>
                    <option value="Dikirim">Dikirim</option>
                    <option value="Terkirim">Terkirim</option>
                    <option value="Gagal Kirim">Gagal Kirim</option>
                    <option value="Retur">Retur</option>
                </select>
            </div>
            <div class="col-md-2 ms-auto">
                <button type="submit" class="btn btn-emerald w-100">Filter Data</button>
            </div>
        </form>

        @if(session('pesan'))
            <div class="alert alert-success py-2 small">{{ session('pesan') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
        @endif

        <table class="table align-middle">
            <thead>
                <tr>
                    <th>NO. RESI & TANGGAL</th>
                    <th>PENERIMA & TUJUAN</th>
                    <th>KURIR PENGANTAR</th>
                    <th>STATUS PAKET</th>
                    <th>TINDAKAN</th>
                </tr>
            </thead>
            <tbody>
                <!-- Baris 1: Status Diterima -> Pindahkan ke Transit -->
                <tr>
                    <td>
                        <div class="fw-bold">PKE-261110-0005</div>
                        <div class="small text-muted">10 Nov 2026 • 4 kg</div>
                    </td>
                    <td>
                        <div>Siti Aminah</div>
                        <div class="small text-muted">Tasikmalaya (Zona 2)</div>
                    </td>
                    <td class="text-muted small">Belum ditugaskan</td>
                    <td><span class="badge bg-info-subtle text-info-emphasis px-3 py-2">DITERIMA</span></td>
                    <td>
                        <form action="{{ url('/admin/paket/status') }}" method="POST">
                            @csrf
                            <input type="hidden" name="paket_id" value="1">
                            <input type="hidden" name="aksi" value="ke_transit">
                            <button type="submit" class="btn btn-sm btn-gold w-100 py-2">Pindahkan ke Transit</button>
                        </form>
                    </td>
                </tr>

                <!-- Baris 2: Status Transit -> Tugaskan Kurir -->
                <tr>
                    <td>
                        <div class="fw-bold">PKE-261105-0012</div>
                        <div class="small fw-bold text-danger">Tertahan 5 Hari</div>
                    </td>
                    <td>
                        <div>Rahmat Hidayat</div>
                        <div class="small text-muted">Bandung (Zona 1)</div>
                    </td>
                    <td>
                        <select class="form-select form-select-sm border-success fw-semibold">
                            <option value="2">KUR-02 (14/20)</option>
                            <option value="3">KUR-03 (0/20)</option>
                            <option value="1" disabled>KUR-01 (20/20 Penuh)</option>
                        </select>
                    </td>
                    <td><span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2">TRANSIT</span></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-emerald w-100 py-2">Tugaskan Kurir</button>
                    </td>
                </tr>

                <!-- Baris 3: Sedang Dikirim -->
                <tr>
                    <td>
                        <div class="fw-bold">PKE-261110-0001</div>
                        <div class="small text-muted">10 Nov 2026 • 2 kg</div>
                    </td>
                    <td>
                        <div>Budi Santoso</div>
                        <div class="small text-muted">Garut (Zona 2)</div>
                    </td>
                    <td class="fw-bold small">KUR-01 (20/20 Penuh)</td>
                    <td><span class="badge bg-info-subtle text-info-emphasis px-3 py-2">DIKIRIM</span></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-secondary w-100 py-2" disabled>Sedang Diantar</button>
                    </td>
                </tr>

                <!-- Baris 4: Gagal 1x -> Kirim Ulang -->
                <tr>
                    <td>
                        <div class="fw-bold">PKE-261109-0008</div>
                        <div class="small text-muted">09 Nov 2026 • 1 kg</div>
                    </td>
                    <td>
                        <div>Deni Kusuma</div>
                        <div class="small text-muted">Cimahi (Zona 1)</div>
                    </td>
                    <td>
                        <select class="form-select form-select-sm border-success fw-semibold">
                            <option value="3">KUR-03 (5/20)</option>
                            <option value="2">KUR-02 (14/20)</option>
                        </select>
                    </td>
                    <td><span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2">GAGAL (1x)</span></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-emerald w-100 py-2">Kirim Ulang</button>
                    </td>
                </tr>

                <!-- Baris 5: Gagal 2x -> Hanya Boleh Retur -->
                <tr>
                    <td>
                        <div class="fw-bold">PKE-261108-0003</div>
                        <div class="small fw-bold text-danger">Gagal Antar 2x</div>
                    </td>
                    <td>
                        <div>Wulan Sari</div>
                        <div class="small text-muted">Jakarta (Zona 3)</div>
                    </td>
                    <td class="small">KUR-01 (Budi)</td>
                    <td><span class="badge bg-danger-subtle text-danger px-3 py-2">GAGAL (2x)</span></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-danger w-100 py-2 fw-bold">Proses Retur</button>
                    </td>
                </tr>

                <!-- Baris 6: CSV Berat Kosong -> Lengkapi Berat -->
                <tr>
                    <td>
                        <div class="fw-bold">PKE-261015-0044</div>
                        <div class="small text-muted">15 Okt 2026 • Berat Kosong</div>
                    </td>
                    <td>
                        <div>Hendra Wijaya</div>
                        <div class="small text-muted">Bogor (Zona 2)</div>
                    </td>
                    <td class="text-muted">-</td>
                    <td><span class="badge bg-danger-subtle text-danger px-3 py-2">PERLU VERIFIKASI</span></td>
                    <td>
                        <button type="button" class="btn btn-sm bg-forest w-100 py-2 fw-bold">Lengkapi Berat</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
