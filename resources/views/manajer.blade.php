@extends('layouts.app')

@section('content')
<div class="sidebar">
    <div class="mb-4">
        <span class="badge bg-gold me-1">&nbsp;&nbsp;</span>
        <span class="fw-bold text-white">PRIANGAN KILAT</span>
        <div class="small text-white-50 mt-1">Panel Manajer ({{ session('nama') }})</div>
    </div>
    <a href="#tarif" class="nav-link active">Pengaturan Tarif Zona</a>
    <a href="#laporan" class="nav-link">Laporan &amp; Pendapatan</a>
    <a href="#cod" class="nav-link">Rekap COD &amp; Performa Kurir</a>
    <a href="#master" class="nav-link">Data Kurir &amp; Pelanggan</a>
    <div class="mt-auto">
        <a href="{{ url('/logout') }}" class="btn btn-sm btn-danger w-100 fw-bold">Keluar</a>
    </div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0 text-dark">Dashboard Manajer &amp; Laporan Eksekutif</h4>
            <small class="text-muted">Kontrol tarif pengiriman, audit pendapatan per zona, dan monitoring setoran COD kurir.</small>
        </div>
    </div>

    @if(session('pesan'))
        <div class="alert alert-success fw-semibold">{{ session('pesan') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger fw-semibold">{{ session('error') }}</div>
    @endif

    {{-- 1. PENGATURAN TARIF ZONA (Butir Inti 2 & Butir 9) --}}
    <div class="card mb-4" id="tarif">
        <div class="card-header bg-emerald text-white fw-bold py-3">
            1. Pengaturan Tarif Per Kilogram (Hanya Berlaku untuk Paket Baru)
        </div>
        <div class="card-body">
            <form action="{{ url('/manajer/tarif') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                @foreach($tarifs as $t)
                <div class="col-md-3">
                    <label class="form-label small fw-bold">
                        Zona {{ $t->zona }} ({{ $t->zona == 1 ? 'Bandung Raya' : ($t->zona == 2 ? 'Jawa Barat Lainnya' : 'Luar Jawa Barat') }})
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="number" name="zona_{{ $t->zona }}" class="form-control fw-bold" value="{{ (int) $t->tarif_per_kg }}" required>
                    </div>
                </div>
                @endforeach
                <div class="col-md-3">
                    <button type="submit" class="btn btn-gold fw-bold w-100">Simpan Perubahan Tarif</button>
                </div>
            </form>
        </div>
    </div>

    {{-- FILTER PERIODE LAPORAN (Menurut Tanggal Masuk - Butir 9) --}}
    <div class="card mb-4" id="laporan">
        <div class="card-body bg-light">
            <form action="{{ url('/manajer') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold mb-1">Dari Tanggal Masuk</label>
                    <input type="date" name="dari" class="form-control form-control-sm" value="{{ $dari }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold mb-1">Sampai Tanggal Masuk</label>
                    <input type="date" name="sampai" class="form-control form-control-sm" value="{{ $sampai }}">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-emerald btn-sm fw-bold px-4">Filter Laporan</button>
                    <a href="{{ url('/manajer') }}" class="btn btn-outline-secondary btn-sm">Reset Semua</a>
                </div>
            </form>
        </div>
    </div>

    {{-- 2. LAPORAN PENGIRIMAN & PENDAPATAN PER ZONA (Butir 9 + Opsional O2) --}}
    <div class="row g-4 mb-4">
        <div class="col-md-5">
            <div class="card h-100">
                <div class="card-header bg-dark text-white fw-bold">
                    2A. Laporan Pengiriman per Status
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">STATUS SAAT INI</th>
                                <th class="text-end pe-3">JUMLAH PAKET</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $totalPaket = 0; @endphp
                            @forelse($laporanStatus as $ls)
                                @php $totalPaket += $ls->total; @endphp
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ strtoupper($ls->status_saat_ini) }}</td>
                                    <td class="text-end pe-3 fw-bold">{{ $ls->total }} paket</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-center py-3 text-muted">Tidak ada paket pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td class="ps-3">TOTAL PAKET MASUK</td>
                                <td class="text-end pe-3">{{ $totalPaket }} paket</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card h-100">
                <div class="card-header bg-dark text-white fw-bold">
                    2B. Pendapatan per Zona (Ongkir + Biaya COD + Asuransi)
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">ZONA TUJUAN</th>
                                    <th class="text-end">ONGKIR</th>
                                    <th class="text-end">BIAYA COD</th>
                                    <th class="text-end">ASURANSI</th>
                                    <th class="text-end pe-3">TOTAL PENDAPATAN</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $grandTotal = 0; @endphp
                                @forelse($pendapatanZona as $pz)
                                    @php 
                                        $sub = $pz->total_ongkir + $pz->total_biaya_cod + $pz->total_asuransi;
                                        $grandTotal += $sub;
                                    @endphp
                                    <tr>
                                        <td class="ps-3 fw-bold">Zona {{ $pz->zona }}</td>
                                        <td class="text-end">Rp{{ number_format($pz->total_ongkir, 0, ',', '.') }}</td>
                                        <td class="text-end">Rp{{ number_format($pz->total_biaya_cod, 0, ',', '.') }}</td>
                                        <td class="text-end">Rp{{ number_format($pz->total_asuransi, 0, ',', '.') }}</td>
                                        <td class="text-end pe-3 fw-bold text-success">Rp{{ number_format($sub, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-3 text-muted">Belum ada pendapatan tercatat.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="4" class="ps-3">GRAND TOTAL PENDAPATAN</td>
                                    <td class="text-end pe-3 text-success">Rp{{ number_format($grandTotal, 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. REKAP COD PER KURIR & PERFORMA KURIR (Butir 8, 9 + Opsional O3) --}}
    <div class="card mb-4" id="cod">
        <div class="card-header bg-emerald text-white fw-bold py-3">
            3. Rekap COD Kumulatif (Semua Paket Terkirim) &amp; Performa Kurir
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">KURIR</th>
                            <th>STATUS AKUN</th>
                            <th class="text-end">COD BELUM DISETOR</th>
                            <th class="text-end">COD SUDAH DISETOR</th>
                            <th class="text-center pe-3">PERFORMA (TERKIRIM vs GAGAL)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rekapKurir as $rk)
                        @php
                            $totalAntar = $rk->jml_terkirim + $rk->jml_gagal;
                            $persenSukses = $totalAntar > 0 ? round(($rk->jml_terkirim / $totalAntar) * 100) : 0;
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <span class="fw-bold">{{ $rk->kode_kurir }}</span> &mdash; {{ $rk->nama }}
                            </td>
                            <td>
                                <span class="badge {{ $rk->status_aktif ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $rk->status_aktif ? 'AKTIF' : 'NONAKTIF' }}
                                </span>
                            </td>
                            <td class="text-end fw-bold text-danger">
                                Rp{{ number_format($rk->cod_belum, 0, ',', '.') }}
                            </td>
                            <td class="text-end fw-bold text-success">
                                Rp{{ number_format($rk->cod_sudah, 0, ',', '.') }}
                            </td>
                            <td class="text-center pe-3">
                                <span class="badge bg-primary">{{ $persenSukses }}% Sukses</span>
                                <small class="text-muted d-block">({{ $rk->jml_terkirim }} Terkirim / {{ $rk->jml_gagal }} Gagal)</small>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 4. DATA PELANGGAN & KURIR (READ-ONLY SESUAI ATURAN MANAJER - Butir 9) --}}
    <div class="card" id="master">
        <div class="card-header bg-light fw-bold">
            4. Daftar Pelanggan Terdaftar (Mode Lihat Saja)
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">NAMA PELANGGAN</th>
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
@endsection