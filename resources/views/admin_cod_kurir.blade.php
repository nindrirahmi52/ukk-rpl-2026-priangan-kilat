@extends('layouts.app')

@section('content')
<div class="sidebar">
    <div class="mb-4">
        <span class="badge bg-gold me-1">&nbsp;&nbsp;</span>
        <span class="fw-bold text-white">PRIANGAN KILAT</span>
        <div class="small text-white-50 mt-1">Panel Admin Loket</div>
    </div>
    <a href="{{ url('/admin/input') }}" class="nav-link">Input Paket Baru</a>
    <a href="{{ url('/admin/paket') }}" class="nav-link">Daftar Paket & Status</a>
    <a href="{{ url('/admin/cod-kurir') }}" class="nav-link active">Setoran COD & Kurir</a>
    <div class="mt-auto">
        <a href="{{ url('/logout') }}" class="btn btn-sm btn-danger w-100 fw-bold">Keluar</a>
    </div>
</div>

<div class="main-content">
    <h4 class="fw-bold mb-1 text-dark">Setoran COD, Data Kurir &amp; Pelanggan</h4>
    <p class="text-muted small mb-4">Konfirmasi setoran uang COD dari kurir serta pengelolaan akun kurir &amp; pengirim.</p>

    @if(session('pesan'))
        <div class="alert alert-success fw-semibold">{{ session('pesan') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger fw-semibold">{{ session('error') }}</div>
    @endif

    {{-- BAGIAN 1: PENCATATAN SETORAN COD (Butir 8) --}}
    <div class="card mb-4">
        <div class="card-header bg-emerald text-white fw-bold py-3">
            1. Daftar Paket COD (Konfirmasi Setoran Kurir)
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">NO. RESI</th>
                            <th>KURIR PENGANTAR</th>
                            <th>STATUS PAKET</th>
                            <th>NILAI COD (UTUH)</th>
                            <th>STATUS SETORAN</th>
                            <th class="pe-3">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($paketCod as $c)
                        <tr>
                            <td class="ps-3 fw-bold">{{ $c->nomor_resi }}</td>
                            <td>{{ $c->kode_kurir ?? '-' }} ({{ $c->nama_kurir ?? 'Belum ada' }})</td>
                            <td>
                                <span class="badge {{ $c->status_saat_ini == 'Terkirim' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ strtoupper($c->status_saat_ini) }}
                                </span>
                            </td>
                            <td class="fw-bold text-dark">Rp{{ number_format($c->nilai_cod, 0, ',', '.') }}</td>
                            <td>
                                @if($c->status_setoran_cod == 'sudah')
                                    <span class="badge bg-success">SUDAH DISETOR</span>
                                @else
                                    <span class="badge bg-warning text-dark">BELUM DISETOR</span>
                                @endif
                            </td>
                            <td class="pe-3">
                                @if($c->status_saat_ini == 'Terkirim' && $c->status_setoran_cod == 'belum')
                                    <form action="{{ url('/admin/cod/setor') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="paket_id" value="{{ $c->id }}">
                                        <button type="submit" class="btn btn-emerald btn-sm fw-bold">
                                            Tandai Sudah Disetor
                                        </button>
                                    </form>
                                @elseif($c->status_setoran_cod == 'sudah')
                                    <span class="small text-muted">Tercatat Lunas</span>
                                @else
                                    <span class="small text-muted">Menunggu paket Terkirim</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-3 text-muted">Belum ada transaksi paket COD.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- BAGIAN 2: KELOLA KURIR (Butir 6 & 12) --}}
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-dark text-white fw-bold">Tambah Akun Kurir Baru</div>
                <div class="card-body">
                    <form action="{{ url('/admin/kurir/simpan') }}" method="POST">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Kode Kurir</label>
                            <input type="text" name="kode_kurir" class="form-control form-control-sm" placeholder="Contoh: KUR-06" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">No. Telepon (Min 10 Angka)</label>
                            <input type="text" name="no_telepon" class="form-control form-control-sm" placeholder="081234567890" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password Sementara (Min 8 Karakter)</label>
                            <input type="text" name="password_awal" class="form-control form-control-sm" value="kurir12345" required>
                        </div>
                        <button type="submit" class="btn btn-emerald btn-sm fw-bold w-100">Simpan Kurir</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-light fw-bold">Daftar Kurir &amp; Kontrol Akun</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">KODE</th>
                                    <th>NAMA &amp; HP</th>
                                    <th>BEBAN</th>
                                    <th>STATUS</th>
                                    <th class="pe-3">AKSI ADMIN</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($kurirs as $k)
                                <tr>
                                    <td class="ps-3 fw-bold">{{ $k->kode_kurir }}</td>
                                    <td>
                                        <div>{{ $k->nama }}</div>
                                        <small class="text-muted">{{ $k->no_telepon }}</small>
                                    </td>
                                    <td><span class="badge bg-primary">{{ $k->beban_aktif }}/20</span></td>
                                    <td>
                                        <span class="badge {{ $k->status_aktif ? 'bg-success' : 'bg-danger' }}">
                                            {{ $k->status_aktif ? 'AKTIF' : 'NONAKTIF' }}
                                        </span>
                                    </td>
                                    <td class="pe-3 d-flex gap-1 py-2">
                                        <form action="{{ url('/admin/kurir/status') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="kurir_id" value="{{ $k->id }}">
                                            <button type="submit" class="btn btn-outline-secondary btn-sm">
                                                {{ $k->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form action="{{ url('/admin/kurir/reset-sandi') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="kurir_id" value="{{ $k->id }}">
                                            <button type="submit" class="btn btn-outline-warning btn-sm" title="Reset jadi kurir12345">
                                                Reset Sandi
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- BAGIAN 3: KELOLA DATA PELANGGAN (Butir 9) --}}
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-dark text-white fw-bold">Tambah Pelanggan / Toko</div>
                <div class="card-body">
                    <form action="{{ url('/admin/pelanggan/simpan') }}" method="POST">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Nama Pengirim / Toko</label>
                            <input type="text" name="nama" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">No. Telepon</label>
                            <input type="text" name="no_telepon" class="form-control form-control-sm" placeholder="081234567890" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alamat Asal</label>
                            <textarea name="alamat" class="form-control form-control-sm" rows="2" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-emerald btn-sm fw-bold w-100">Simpan Pelanggan</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-light fw-bold">Daftar Pelanggan Terdaftar</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">NAMA PENGIRIM</th>
                                    <th>NO. TELEPON</th>
                                    <th class="pe-3">ALAMAT</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pelanggans as $plg)
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $plg->nama }}</td>
                                    <td>{{ $plg->no_telepon }}</td>
                                    <td class="pe-3 small text-muted">{{ $plg->alamat }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection