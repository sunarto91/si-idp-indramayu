@extends('layouts.app')

@section('title', 'Master SKJ')

@section('content')
<div class="container-fluid">

    {{-- Judul halaman --}}
    <div class="si-page-heading mb-4">
        <h3 class="mb-1">Master SKJ</h3>

        <p class="text-muted mb-0">
            Standar Kompetensi Jabatan ASN Pemerintah Kabupaten Indramayu.
        </p>
    </div>

    {{-- Statistik global SKJ --}}
    @php
        $kartuStatistik = [
            ['key' => 'total', 'label' => 'Total SKJ', 'icon' => 'bi-book'],
            ['key' => 'referensi', 'label' => 'SKJ Referensi', 'icon' => 'bi-journal-text'],
            ['key' => 'spesifik', 'label' => 'SKJ Spesifik', 'icon' => 'bi-briefcase'],
            ['key' => 'draft', 'label' => 'Draft', 'icon' => 'bi-file-earmark-text'],
            ['key' => 'terverifikasi', 'label' => 'Terverifikasi', 'icon' => 'bi-shield-check'],
            ['key' => 'ditolak', 'label' => 'Ditolak', 'icon' => 'bi-x-circle'],
            ['key' => 'aktif', 'label' => 'Aktif', 'icon' => 'bi-check-circle'],
            ['key' => 'nonaktif', 'label' => 'Nonaktif', 'icon' => 'bi-dash-circle'],
        ];
    @endphp

    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">

        @foreach ($kartuStatistik as $kartu)

            <div class="col">

                <div class="card stat-card shadow-sm h-100">

                    <div class="card-body">

                        <div class="si-stat-header">

                            <span class="si-stat-label">
                                {{ $kartu['label'] }}
                            </span>

                            <span class="si-stat-icon-box"
                                  aria-hidden="true">
                                <i class="bi {{ $kartu['icon'] }}"></i>
                            </span>

                        </div>

                        <div class="si-stat-value">
                            {{ $statistik[$kartu['key']] }}
                        </div>

                    </div>

                </div>

            </div>

        @endforeach

    </div>

    {{-- Informasi status pengelolaan --}}
    <div class="alert alert-info d-flex align-items-start gap-2">

        <i class="bi bi-info-circle"
           aria-hidden="true"></i>

        <div>
            SKJ merupakan acuan kompetensi yang dipersyaratkan
            untuk suatu jabatan. Data pada halaman ini bersifat
            hanya baca. SKJ berstatus draft atau nonaktif
            belum dapat digunakan sebagai standar aktif.
        </div>

    </div>

    {{-- Kesalahan validasi --}}
    @if ($errors->any())

        <div class="alert alert-danger" role="alert">

            <ul class="mb-0">

                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach

            </ul>

        </div>

    @endif

    {{-- Pencarian dan filter --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-white">
            <i class="bi bi-funnel me-1"></i>
            Pencarian dan Filter
        </div>

        <div class="card-body">

            <form method="GET"
                  action="{{ route('skj.index') }}">

                <div class="row g-3">

                    {{-- Pencarian --}}
                    <div class="col-12 col-lg-4">

                        <label for="search" class="form-label">
                            Pencarian
                        </label>

                        <input type="text"
                               id="search"
                               name="search"
                               class="form-control"
                               placeholder="Cari kode atau nama SKJ..."
                               maxlength="150"
                               value="{{ $search }}">

                    </div>

                    {{-- Jenis standar --}}
                    <div class="col-md-6 col-lg-4">

                        <label for="jenis_standar" class="form-label">
                            Jenis Standar
                        </label>

                        <select id="jenis_standar"
                                name="jenis_standar"
                                class="form-select">

                            <option value="">Semua Jenis</option>

                            <option value="referensi"
                                @selected($jenisStandar === 'referensi')>
                                Referensi
                            </option>

                            <option value="spesifik"
                                @selected($jenisStandar === 'spesifik')>
                                Spesifik
                            </option>

                        </select>

                    </div>

                    {{-- Kelompok jabatan --}}
                    <div class="col-md-6 col-lg-4">

                        <label for="kelompok_jabatan_id"
                               class="form-label">
                            Kelompok Jabatan
                        </label>

                        <select id="kelompok_jabatan_id"
                                name="kelompok_jabatan_id"
                                class="form-select">

                            <option value="">
                                Semua Kelompok Jabatan
                            </option>

                            @foreach ($kelompokJabatan as $kelompok)

                                <option value="{{ $kelompok->id }}"
                                    @selected($kelompokJabatanId === (int) $kelompok->id)>

                                    {{ $kelompok->nama }}

                                    @if (! $kelompok->is_active)
                                        (Nonaktif)
                                    @endif

                                </option>

                            @endforeach

                        </select>

                    </div>

                    {{-- Jenjang --}}
                    <div class="col-md-6 col-lg-3">

                        <label for="jenjang" class="form-label">
                            Jenjang
                        </label>

                        <select id="jenjang"
                                name="jenjang"
                                class="form-select">

                            <option value="">Semua Jenjang</option>

                            @foreach ($opsiJenjang as $opsi)

                                <option value="{{ $opsi->nilai }}"
                                    @selected(mb_strtolower($jenjang) === mb_strtolower($opsi->nilai))>

                                    {{ $opsi->label }}

                                </option>

                            @endforeach

                        </select>

                    </div>

                    {{-- Versi --}}
                    <div class="col-md-6 col-lg-3">

                        <label for="versi" class="form-label">
                            Versi
                        </label>

                        <select id="versi"
                                name="versi"
                                class="form-select">

                            <option value="">Semua Versi</option>

                            @foreach ($opsiVersi as $opsi)

                                <option value="{{ $opsi }}"
                                    @selected($versi === (int) $opsi)>

                                    Versi {{ $opsi }}

                                </option>

                            @endforeach

                        </select>

                    </div>

                    {{-- Status verifikasi --}}
                    <div class="col-md-6 col-lg-3">

                        <label for="status_verifikasi"
                               class="form-label">
                            Status Verifikasi
                        </label>

                        <select id="status_verifikasi"
                                name="status_verifikasi"
                                class="form-select">

                            <option value="">Semua Verifikasi</option>

                            <option value="draft"
                                @selected($statusVerifikasi === 'draft')>
                                Draft
                            </option>

                            <option value="terverifikasi"
                                @selected($statusVerifikasi === 'terverifikasi')>
                                Terverifikasi
                            </option>

                            <option value="ditolak"
                                @selected($statusVerifikasi === 'ditolak')>
                                Ditolak
                            </option>

                        </select>

                    </div>

                    {{-- Status keaktifan --}}
                    <div class="col-md-6 col-lg-3">

                        <label for="status" class="form-label">
                            Status Keaktifan
                        </label>

                        <select id="status"
                                name="status"
                                class="form-select">

                            <option value="">Semua Status</option>

                            <option value="1"
                                @selected($status === 1)>
                                Aktif
                            </option>

                            <option value="0"
                                @selected($status === 0)>
                                Nonaktif
                            </option>

                        </select>

                    </div>

                    {{-- Tombol filter --}}
                    <div class="col-12">

                        <div class="d-flex flex-wrap gap-2">

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="bi bi-search me-1"></i>
                                Filter

                            </button>

                            <a href="{{ route('skj.index') }}"
                               class="btn btn-outline-secondary">

                                <i class="bi bi-arrow-counterclockwise me-1"></i>
                                Reset

                            </a>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </div>

    {{-- Tabel Master SKJ --}}
    <div class="card shadow-sm">

        <div class="card-header bg-white
                    d-flex flex-wrap justify-content-between
                    align-items-center gap-2">

            <span>
                <i class="bi bi-journal-text me-1"></i>
                Daftar Standar Kompetensi Jabatan
            </span>

            <span class="text-muted small">
                {{ $skj->total() }} data
            </span>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th scope="col">No.</th>
                            <th scope="col">Kode dan Nama SKJ</th>
                            <th scope="col">Jenis</th>
                            <th scope="col">Kelompok / Jabatan</th>
                            <th scope="col">Jenjang</th>
                            <th scope="col" class="text-center">Versi</th>
                            <th scope="col" class="text-center">Kompetensi</th>
                            <th scope="col">Verifikasi</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($skj as $item)

                            <tr>

                                {{-- Nomor urut --}}
                                <td>
                                    {{ $skj->firstItem() + $loop->index }}
                                </td>

                                {{-- Kode dan nama --}}
                                <td>

                                    <span class="fw-semibold text-nowrap">
                                        {{ $item->kode }}
                                    </span>

                                    <div class="small text-muted mt-1">
                                        {{ $item->nama }}
                                    </div>

                                </td>

                                {{-- Jenis standar --}}
                                <td>

                                    @if ($item->jenis_standar === 'referensi')

                                        <span class="badge text-bg-primary">
                                            Referensi
                                        </span>

                                    @elseif ($item->jenis_standar === 'spesifik')

                                        <span class="badge text-bg-dark">
                                            Spesifik
                                        </span>

                                    @else

                                        {{ $item->jenis_standar }}

                                    @endif

                                </td>

                                {{-- Kelompok jabatan atau jabatan spesifik --}}
                                <td>

                                    @if ($item->jenis_standar === 'referensi')

                                        {{ $item->kelompokJabatan?->nama ?? '—' }}

                                    @else

                                        <span class="fw-semibold">
                                            {{ $item->jabatan?->nama ?? '—' }}
                                        </span>

                                        <div class="small text-muted mt-1">
                                            {{ $item->jabatan?->kelompokJabatan?->nama ?? '—' }}
                                        </div>

                                    @endif

                                </td>

                                {{-- Jenjang --}}
                                <td>
                                    {{ filled($item->jenjang) ? $item->jenjang : '—' }}
                                </td>

                                {{-- Versi --}}
                                <td class="text-center">

                                    <span class="badge bg-light text-dark border">
                                        V{{ $item->versi }}
                                    </span>

                                </td>

                                {{-- Jumlah detail kompetensi --}}
                                <td class="text-center">
                                    {{ $item->detail_skj_count }}
                                </td>

                                {{-- Verifikasi --}}
                                <td>

                                    @switch($item->status_verifikasi)

                                        @case('draft')

                                            <span class="badge text-bg-warning">
                                                Draft
                                            </span>

                                            @break

                                        @case('terverifikasi')

                                            <span class="badge text-bg-success">
                                                Terverifikasi
                                            </span>

                                            @break

                                        @case('ditolak')

                                            <span class="badge text-bg-danger">
                                                Ditolak
                                            </span>

                                            @break

                                        @default

                                            <span class="badge text-bg-secondary">
                                                {{ $item->status_verifikasi }}
                                            </span>

                                    @endswitch

                                </td>

                                {{-- Keaktifan --}}
                                <td>

                                    @if ($item->is_active)

                                        <span class="badge text-bg-success">
                                            Aktif
                                        </span>

                                    @else

                                        <span class="badge text-bg-secondary">
                                            Nonaktif
                                        </span>

                                    @endif

                                </td>

                                {{-- Aksi detail --}}
                                <td>

                                    <a href="{{ route('skj.show', $item) }}"
                                       class="btn btn-sm btn-outline-primary text-nowrap"
                                       aria-label="Lihat detail {{ $item->kode }}">

                                        <i class="bi bi-eye me-1"></i>
                                        Detail

                                    </a>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="10"
                                    class="text-center text-muted py-5">

                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>

                                    @if ($skj->total() > 0)

                                        Tidak terdapat data pada halaman ini.

                                        <a href="{{ $skj->url(1) }}"
                                           class="d-block mt-2">
                                            Kembali ke halaman pertama
                                        </a>

                                    @elseif ($statistik['total'] > 0)

                                        Tidak ada data SKJ yang sesuai
                                        dengan filter.

                                    @else

                                        Belum tersedia data SKJ.

                                    @endif

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Informasi jumlah data --}}
            @if ($skj->count() > 0)

                <div class="small text-muted mt-3">

                    Menampilkan {{ $skj->firstItem() }}
                    sampai {{ $skj->lastItem() }}
                    dari {{ $skj->total() }} data SKJ.

                </div>

            @endif

            {{-- Pagination --}}
            @if ($skj->hasPages())

                <div class="mt-3">
                    {{ $skj->links() }}
                </div>

            @endif

        </div>

    </div>

</div>
@endsection
