<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Paket & Status - Priangan Kilat Express</title>
    <link href="{{ asset('bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <style>
        body { background-color: #f4f6f4; font-family: system-ui, -apple-system, sans-serif; }
        .sidebar { background-color: #143624; min-height: 100vh; color: #fff; }
        .sidebar .nav-link { color: #d1e2d8; border-radius: 8px; margin-bottom: 6px; padding: 10px 14px; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { background-color: #21593c; color: #fff; font-weight: 600; }
        .btn-emerald { background-color: #1d6f42; color: #fff; border: none; font-weight: 600; }
        .btn-emerald:hover { background-color: #155331; color: #fff; }
        .btn-gold { background-color: #eab308; color: #111; border: none; font-weight: 600; }
        .btn-gold:hover { background-color: #ca8a04; color: #111; }
    </style>
</head>
<body>
@php
    use Illuminate\Support\Facades\DB;

    // ambil parameter pencarian & filter status dari url
    $q = request('q');
    $statusFilter = request('status');

    // join tabel pakets sama tarif_zonas & users biar nama zona sama kode kurirnya muncul
    $query = DB::table('pakets')
        ->leftJoin('tarif_zonas', 'pakets.zona_id', '=', 'tarif_zonas.id')
        ->leftJoin('users', 'pakets.kurir_id', '=', 'users.id')
        ->select(
            'pakets.*',
            'tarif_zonas.nama_zona',
            'tarif_zonas.zona as nomor_zona',
            'users.kode_kurir',
            'users.nama as nama_kurir'
        )
        ->orderByDesc('pakets.id');

    if ($q) {
        $query->where(function ($sub) use ($q) {
            $sub->where('pakets.nomor_resi', 'like', "%{$q}%")
                ->orWhere('pakets.nama_penerima', 'like', "%{$q}%");
        });
    }
    if ($statusFilter && $statusFilter !== 'Semua Status') {
        $query->where('pakets.status_saat_ini', $statusFilter);
    }

    $daftarPaket = $query->get();

    // ambil kurir yang aktif + itung berapa paket dikirim yang lagi dia bawa (maks 20)
    $kurirs = DB::table('users')
        ->where('role', 'kurir')
        ->where('status_aktif', true)
        ->get()
        ->map(function ($k) {
            $k->muatan_aktif = DB::table('pakets')
                ->where('kurir_id', $k->id)
                ->where('status_saat_ini', 'Dikirim')
                ->count();
            return $k;
        });

    // itung statistik kartu atas (termasuk penanda paket transit > 3 hari)
    $tertahanTransit = DB::table('pakets')
        ->where('status_saat_ini', 'Transit')
        ->where('tanggal_masuk', '<', now()->subDays(3))
        ->count();
    $sedangDikirim = DB::table('pakets')->where('status_saat_ini', 'Dikirim')->count();
    $perluVerifikasi = DB::table('pakets')->where('perlu_verifikasi', true)->count();
@endphp

<div class="container-fluid">
    <div class="row">
        {{-- menu navigasi samping khusus admin --}}
        <div class="col-md-2 sidebar p-3 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex align-items-center gap-2 mb-4 px-2">
                    <span class="badge bg-warning text-dark">PKE</span>
                    <div>
                        <div class="fw-bold lh-1">PRIANGAN KILAT</div>
                        <small class="text-white-50">Panel Admin</small>
                    </div>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link" href="{{ url('/admin/input') }}">Input Paket Baru</a>
                    <a class="nav-link active" href="{{ url('/admin/paket') }}">Daftar Paket & Status</a>
                    <a class="nav-link" href="{{ url('/admin/cod-kurir') }}">Setoran COD & Kurir</a>
                </nav>
            </div>
            <div>
                <a href="{{ url('/ubah-password') }}" class="btn btn-outline-light btn-sm w-100 mb-2">Ubah Password</a>
                <form action="{{ url('/logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm w-100">Keluar</button>
                </form>
            </div>
        </div>

        {{-- konten utama daftar paket --}}
        <div class="col-md-10 p-4">
            {{-- 3 kartu ringkasan indikator di atas --}}
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm border-start border-danger border-4">
                        <div class="card-body">
                            <small class="text-muted fw-bold">TERTAHAN &gt; 3 HARI DI TRANSIT</small>
                            <h3 class="text-danger fw-bold mb-0">{{ $tertahanTransit }} Paket</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm border-start border-success border-4">
                        <div class="card-body">
                            <small class="text-muted fw-bold">PAKET SEDANG DIKIRIM KURIR</small>
                            <h3 class="text-success fw-bold mb-0">{{ $sedangDikirim }} Paket Aktif</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm border-start border-warning border-4">
                        <div class="card-body">
                            <small class="text-muted fw-bold">DATA BERAT BELUM LENGKAP</small>
                            <h3 class="text-warning fw-bold mb-0">{{ $perluVerifikasi }} Perlu Verifikasi</h3>
                        </div>
                    </div>
                </div>
            </div>

            {{-- form pencarian resi / penerima & filter status --}}
            <div class="card border-0 shadow-sm p-3 mb-3">
                <form method="GET" action="{{ url('/admin/paket') }}" class="row g-2">
                    <div class="col-md-5">
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari Nomor Resi / Nama Penerima...">
                    </div>
                    <div class="col-md-4">
                        <select name="status" class="form-select">
                            <option value="Semua Status">Semua Status</option>
                            @foreach(['Diterima', 'Transit', 'Dikirim', 'Terkirim', 'Gagal Kirim', 'Retur'] as $st)
                                <option value="{{ $st }}" {{ $statusFilter === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-emerald w-100">Filter Data</button>
                    </div>
                </form>
            </div>

            {{-- alert notifikasi sukses / error dari controller --}}
            @if(session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif
            @if(session('pesan'))
                <div class="alert alert-success py-2">{{ session('pesan') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger py-2">{{ session('error') }}</div>
            @endif

            {{-- form upload & impor data awal csv --}}
            <div class="card border-0 shadow-sm">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body py-3">
                        <form action="{{ route('admin.import.csv') }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-center">
                            @csrf
                            <div class="col-auto"><strong class="text-success">Impor Data Awal CSV:</strong></div>
                            <div class="col-md-5"><input type="file" name="file_csv" accept=".csv" class="form-control form-control-sm" required></div>
                            <div class="col-auto"><button type="submit" class="btn btn-sm btn-success">Unggah &amp; Impor CSV</button></div>
                            <div class="col-12"><small class="text-muted">Mendukung <code>kurir.csv</code>, <code>pelanggan.csv</code>, &amp; <code>paket_historis.csv</code> (otomatis melewati &amp; melaporkan baris duplikat/invalid).</small></div>
                        </form>
                        @if(session('csv_skipped') && count(session('csv_skipped')) > 0)
                            <div class="alert alert-warning mt-2 mb-0 py-2 small">
                                <strong>Laporan Baris Dilewati ({{ count(session('csv_skipped')) }}):</strong>
                                <ul class="mb-0 mt-1">
                                    @foreach(session('csv_skipped') as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- tabel utama daftar paket & tombol ubah status berjenjang --}}
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-success">
                            <tr>
                                <th>NO. RESI & TANGGAL</th>
                                <th>PENERIMA & TUJUAN</th>
                                <th>KURIR PENGANTAR</th>
                                <th>STATUS PAKET</th>
                                <th style="width: 210px;">TINDAKAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($daftarPaket as $paket)
                                @php
                                    $status = $paket->status_saat_ini;
                                    $formId = 'form-paket-' . $paket->id;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-bold">{{ $paket->nomor_resi }}</div>
                                        <div class="small text-muted">
                                            {{ \Carbon\Carbon::parse($paket->tanggal_masuk)->format('d M Y') }} &bull; {{ $paket->berat_bulat_kg }} kg
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $paket->nama_penerima }}</div>
                                        <div class="small text-muted">{{ $paket->kota_tujuan }} (Zona {{ $paket->nomor_zona ?? $paket->zona_id }})</div>
                                    </td>
                                    <td>
                                        {{-- dropdown pilih kurir cuma aktif kalo status Transit atau Gagal Kirim (< 2x) --}}
                                        @if(in_array($status, ['Transit', 'Gagal Kirim']) && ($paket->gagal_kirim_count ?? 0) < 2)
                                            <select name="kurir_id" form="{{ $formId }}" class="form-select form-select-sm border-success fw-semibold" required>
                                                <option value="">-- Pilih Kurir --</option>
                                                @foreach($kurirs as $k)
                                                    @php $penuh = $k->muatan_aktif >= 20; @endphp
                                                    <option value="{{ $k->id }}" {{ $penuh ? 'disabled' : '' }} {{ $paket->kurir_id == $k->id ? 'selected' : '' }}>
                                                        {{ $k->kode_kurir }} ({{ $k->muatan_aktif }}/20{{ $penuh ? ' Penuh' : '' }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        @elseif($paket->kode_kurir)
                                            <span class="fw-bold small">{{ $paket->kode_kurir }} ({{ $paket->nama_kurir }})</span>
                                        @else
                                            <span class="text-muted small">Belum ditugaskan</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $badge = match($status) {
                                                'Diterima'    => 'bg-info-subtle text-info-emphasis',
                                                'Transit'     => 'bg-warning-subtle text-warning-emphasis',
                                                'Dikirim'     => 'bg-primary-subtle text-primary-emphasis',
                                                'Terkirim'    => 'bg-success-subtle text-success-emphasis',
                                                'Gagal Kirim' => 'bg-danger-subtle text-danger-emphasis',
                                                'Retur'       => 'bg-secondary-subtle text-secondary-emphasis',
                                                default       => 'bg-light text-dark',
                                            };
                                        @endphp
                                        <span class="badge {{ $badge }} px-3 py-2 text-uppercase">
                                            {{ $status }}
                                            @if($status === 'Gagal Kirim')
                                                ({{ $paket->gagal_kirim_count ?? 1 }}x)
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        {{-- tombol aksi sesuai tahap status biar ga bisa loncat --}}
                                        @if($status === 'Diterima')
                                            <form id="{{ $formId }}" action="{{ url('/admin/paket/status') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                                                <input type="hidden" name="aksi" value="ke_transit">
                                                <button type="submit" class="btn btn-sm btn-gold w-100 py-2">Pindahkan ke Transit</button>
                                            </form>
                                        @elseif($status === 'Transit')
                                            <form id="{{ $formId }}" action="{{ url('/admin/paket/status') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                                                <input type="hidden" name="aksi" value="tugaskan_kurir">
                                                <button type="submit" class="btn btn-sm btn-emerald w-100 py-2">Tugaskan Kurir</button>
                                            </form>
                                        @elseif($status === 'Gagal Kirim' && ($paket->gagal_kirim_count ?? 0) < 2)
                                            <form id="{{ $formId }}" action="{{ url('/admin/paket/status') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                                                <input type="hidden" name="aksi" value="tugaskan_kurir">
                                                <button type="submit" class="btn btn-sm btn-emerald w-100 py-2">Kirim Ulang</button>
                                            </form>
                                        @elseif($status === 'Gagal Kirim' && ($paket->gagal_kirim_count ?? 0) >= 2)
                                            <form id="{{ $formId }}" action="{{ url('/admin/paket/status') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                                                <input type="hidden" name="aksi" value="ke_retur">
                                                <button type="submit" class="btn btn-sm btn-danger w-100 py-2">Proses Retur</button>
                                            </form>
                                        @elseif($status === 'Dikirim')
                                            <button type="button" class="btn btn-sm btn-secondary w-100 py-2" disabled>Sedang Diantar</button>
                                        @elseif($status === 'Retur')
                                            <form action="{{ route('admin.paket.destroy', $paket->id) }}" method="POST" onsubmit="return confirm('Yakin hapus permanen paket retur {{ $paket->nomor_resi }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger w-100 py-2">Hapus Retur</button>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-success w-100 py-2" disabled>Selesai</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Belum ada data paket.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>