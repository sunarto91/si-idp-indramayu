@extends('layouts.app')

@section('title', 'Detail Master SKJ')

@section('content')
<div class="container-fluid">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-3">

        <ol class="breadcrumb">

            <li class="breadcrumb-item">
                <a href="{{ route('dashboard') }}">
                    Dashboard
                </a>
            </li>

            <li class="breadcrumb-item">
                <a href="{{ route('skj.index') }}">
                    Master SKJ
                </a>
            </li>

            <li class="breadcrumb-item active"
                aria-current="page">
                Detail SKJ
            </li>

        </ol>

    </nav>

    {{-- Header halaman --}}
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div class="si-page-heading">

            <h3 class="mb-1">Detail Master SKJ</h3>

            <p class="text-muted mb-0">
                {{ $skj->nama }}
            </p>

        </div>

        <a href="{{ route('skj.index') }}"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-1"></i>
            Kembali

        </a>

    </div>

    {{-- Peringatan status SKJ --}}
    @if ($skj->status_verifikasi !== 'terverifikasi' || ! $skj->is_active)

        <div class="alert alert-warning d-flex align-items-start gap-2"
             role="alert">

            <i class="bi bi-exclamation-triangle"
               aria-hidden="true"></i>

            <div>
                SKJ ini belum memenuhi kombinasi status
                terverifikasi dan aktif. Data belum dapat
                digunakan sebagai standar kompetensi aktif.
            </div>

        </div>

    @endif

    {{-- Identitas SKJ --}}
    <div class="card stat-card shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-2">

                <strong>
                    <i class="bi bi-journal-text me-1"></i>
                    Identitas Standar Kompetensi Jabatan
                </strong>

                <span class="badge bg-light text-dark border">
                    Versi {{ $skj->versi }}
                </span>

            </div>

        </div>

        <div class="card-body p-4">

            <div class="row g-4">

                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Kode SKJ
                    </div>

                    <div class="fw-semibold text-break">
                        {{ $skj->kode }}
                    </div>

                </div>

                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Nama SKJ
                    </div>

                    <div class="fw-semibold">
                        {{ $skj->nama }}
                    </div>

                </div>

                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Jenis Standar
                    </div>

                    @if ($skj->jenis_standar === 'referensi')

                        <span class="badge text-bg-primary">
                            Referensi
                        </span>

                    @elseif ($skj->jenis_standar === 'spesifik')

                        <span class="badge text-bg-dark">
                            Spesifik
                        </span>

                    @else

                        {{ $skj->jenis_standar }}

                    @endif

                </div>

                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Kelompok Jabatan
                    </div>

                    <div class="fw-semibold">

                        @if ($skj->jenis_standar === 'referensi')

                            {{ $skj->kelompokJabatan?->nama ?? '—' }}

                        @else

                            {{ $skj->jabatan?->kelompokJabatan?->nama ?? '—' }}

                        @endif

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Jabatan Spesifik
                    </div>

                    <div class="fw-semibold">

                        @if ($skj->jenis_standar === 'spesifik')

                            {{ $skj->jabatan?->nama ?? '—' }}

                        @else

                            Tidak berlaku untuk SKJ referensi

                        @endif

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Jenjang
                    </div>

                    <div class="fw-semibold">
                        {{ filled($skj->jenjang) ? $skj->jenjang : '—' }}
                    </div>

                </div>

                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Versi SKJ
                    </div>

                    <div class="fw-semibold">
                        {{ $skj->versi }}
                    </div>

                </div>

                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Jumlah Kompetensi
                    </div>

                    <div class="fw-semibold">
                        {{ $skj->detailSkj->count() }} kompetensi
                    </div>

                </div>

            </div>

        </div>

    </div>

    {{-- Regulasi dan verifikasi --}}
    <div class="row g-3 mb-4">

        {{-- Sumber regulasi --}}
        <div class="col-lg-7">

            <div class="card shadow-sm h-100">

                <div class="card-header bg-white py-3">

                    <strong>
                        <i class="bi bi-file-earmark-text me-1"></i>
                        Sumber Regulasi
                    </strong>

                </div>

                <div class="card-body p-4">

                    <div class="mb-4">

                        <div class="small text-muted mb-1">
                            Dasar Regulasi
                        </div>

                        <div class="fw-semibold">
                            {{ $skj->sumber_regulasi ?: '—' }}
                        </div>

                    </div>

                    <div class="mb-4">

                        <div class="small text-muted mb-1">
                            Referensi Lampiran
                        </div>

                        <div>
                            {{ $skj->referensi_lampiran ?: '—' }}
                        </div>

                    </div>

                    <div class="mb-4">

                        <div class="small text-muted mb-1">
                            Dokumen Sumber
                        </div>

                        @php
                            $urlDokumen = trim($skj->url_dokumen ?? '');

                            $urlAman = filter_var(
                                $urlDokumen,
                                FILTER_VALIDATE_URL
                            ) !== false
                                && in_array(
                                    strtolower((string) parse_url(
                                        $urlDokumen,
                                        PHP_URL_SCHEME
                                    )),
                                    ['http', 'https'],
                                    true
                                );
                        @endphp

                        @if ($urlAman)

                            <a href="{{ $urlDokumen }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-sm btn-outline-primary">

                                <i class="bi bi-box-arrow-up-right me-1"></i>
                                Buka Dokumen Sumber

                            </a>

                        @elseif ($urlDokumen !== '')

                            <span class="text-muted">
                                Tautan dokumen tidak valid.
                            </span>

                        @else

                            <span class="text-muted">
                                Belum tersedia
                            </span>

                        @endif

                    </div>

                    <div class="row g-3">

                        <div class="col-sm-6">

                            <div class="small text-muted mb-1">
                                Tanggal Berlaku
                            </div>

                            <div class="fw-semibold">
                                {{ $skj->tanggal_berlaku?->format('d-m-Y') ?? 'Belum ditetapkan' }}
                            </div>

                        </div>

                        <div class="col-sm-6">

                            <div class="small text-muted mb-1">
                                Tanggal Berakhir
                            </div>

                            <div class="fw-semibold">
                                {{ $skj->tanggal_berakhir?->format('d-m-Y') ?? 'Belum ditetapkan' }}
                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        {{-- Informasi verifikasi --}}
        <div class="col-lg-5">

            <div class="card shadow-sm h-100">

                <div class="card-header bg-white py-3">

                    <strong>
                        <i class="bi bi-shield-check me-1"></i>
                        Verifikasi dan Keaktifan
                    </strong>

                </div>

                <div class="card-body p-4">

                    <div class="mb-4">

                        <div class="small text-muted mb-1">
                            Status Verifikasi
                        </div>

                        @switch($skj->status_verifikasi)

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
                                    {{ $skj->status_verifikasi }}
                                </span>

                        @endswitch

                    </div>

                    <div class="mb-4">

                        <div class="small text-muted mb-1">
                            Diverifikasi Oleh
                        </div>

                        <div class="fw-semibold">
                            {{ $skj->verifikator?->name ?? 'Belum tersedia' }}
                        </div>

                    </div>

                    <div class="mb-4">

                        <div class="small text-muted mb-1">
                            Waktu Verifikasi
                        </div>

                        <div class="fw-semibold">
                            {{ $skj->diverifikasi_pada?->format('d-m-Y H:i') ?? 'Belum tersedia' }}
                        </div>

                    </div>

                    <div class="small text-muted mb-1">
                        Status Keaktifan
                    </div>

                    @if ($skj->is_active)

                        <span class="badge text-bg-success">
                            Aktif
                        </span>

                    @else

                        <span class="badge text-bg-secondary">
                            Nonaktif
                        </span>

                    @endif

                </div>

            </div>

        </div>

    </div>

    {{-- Keterangan SKJ --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <strong>
                <i class="bi bi-info-circle me-1"></i>
                Keterangan
            </strong>

        </div>

        <div class="card-body p-4">

            <div style="white-space: pre-line;">{{ $skj->keterangan ?: 'Tidak ada keterangan.' }}</div>

        </div>

    </div>

    {{-- Detail standar kompetensi --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-2">

                <strong>
                    <i class="bi bi-list-check me-1"></i>
                    Daftar Standar Kompetensi
                </strong>

                <span class="small text-muted">
                    {{ $skj->detailSkj->count() }} kompetensi
                </span>

            </div>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover
                              align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th scope="col">No.</th>
                            <th scope="col">Kode</th>
                            <th scope="col">Nama Kompetensi</th>
                            <th scope="col">Jenis Kompetensi</th>
                            <th scope="col" class="text-center">
                                Level Standar
                            </th>
                            <th scope="col">Deskripsi Level</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($skj->detailSkj as $detail)

                            <tr>

                                <td>
                                    {{ $loop->iteration }}
                                </td>

                                <td class="text-nowrap">

                                    @if ($detail->kompetensi)

                                        <a href="{{ route('kompetensi.show', $detail->kompetensi) }}"
                                           class="fw-semibold text-decoration-none">

                                            {{ $detail->kompetensi->kode }}

                                        </a>

                                    @else

                                        —

                                    @endif

                                </td>

                                <td>
                                    {{ $detail->kompetensi?->nama ?? '—' }}
                                </td>

                                <td>

                                    @if ($detail->kompetensi?->jenis === 'manajerial')

                                        Manajerial

                                    @elseif ($detail->kompetensi?->jenis === 'sosial_kultural')

                                        Sosial Kultural

                                    @else

                                        {{ $detail->kompetensi?->jenis ?? '—' }}

                                    @endif

                                </td>

                                <td class="text-center">

                                    @if ($detail->levelKompetensi)

                                        <span class="badge bg-light text-dark border text-nowrap">

                                            Level {{ $detail->levelKompetensi->level }}

                                        </span>

                                    @else

                                        —

                                    @endif

                                </td>

                                <td style="white-space: pre-line;">{{ $detail->levelKompetensi?->deskripsi ?? '—' }}</td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="6"
                                    class="text-center text-muted py-5">

                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>

                                    Belum tersedia detail kompetensi
                                    untuk SKJ ini.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>


{{-- Riwayat versioning SKJ --}}
<div class="card shadow-sm mb-4">

    <div class="card-header bg-white py-3">

        <div class="d-flex flex-wrap justify-content-between
                    align-items-center gap-2">

            <strong>
                <i class="bi bi-clock-history me-1"></i>
                Riwayat Versi SKJ
            </strong>

            <span class="small text-muted">
                {{ $riwayatVersi->count() }} versi
            </span>

        </div>

    </div>

    <div class="card-body">

        {{-- Identitas kelompok riwayat --}}
        <div class="mb-3">

            <div class="small text-muted mb-1">
                Riwayat standar untuk
            </div>

            <div class="fw-semibold">

                @if ($skj->jenis_standar === 'referensi')

                    {{ $skj->kelompokJabatan?->nama ?? '—' }}

                    @if (filled($skj->jenjang))
                        — {{ $skj->jenjang }}
                    @endif

                @else

                    {{ $skj->jabatan?->nama ?? '—' }}

                @endif

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-bordered table-hover
                          align-middle mb-0">

                <thead class="table-light">

                    <tr>

                        <th scope="col"
                            class="text-center">
                            Versi
                        </th>

                        <th scope="col">
                            Kode SKJ
                        </th>

                        <th scope="col">
                            Sumber Regulasi
                        </th>

                        <th scope="col">
                            Periode Berlaku
                        </th>

                        <th scope="col">
                            Verifikasi
                        </th>

                        <th scope="col">
                            Status
                        </th>

                        <th scope="col">
                            Aksi
                        </th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($riwayatVersi as $itemVersi)

                        <tr @class([
                            'table-active' => $itemVersi->is($skj),
                        ])>

                            {{-- Nomor versi --}}
                            <td class="text-center">

                                <span class="badge bg-light
                                             text-dark border">

                                    V{{ $itemVersi->versi }}

                                </span>

                                @if ($loop->first)

                                    <div class="small text-muted mt-2">
                                        Versi tertinggi
                                    </div>

                                @endif

                            </td>

                            {{-- Kode dan nama SKJ --}}
                            <td>

                                <div class="fw-semibold text-nowrap">
                                    {{ $itemVersi->kode }}
                                </div>

                                <div class="small text-muted mt-1">
                                    {{ $itemVersi->nama }}
                                </div>

                            </td>

                            {{-- Sumber regulasi --}}
                            <td>
                                {{ $itemVersi->sumber_regulasi ?: '—' }}
                            </td>

                            {{-- Periode berlaku --}}
                            <td>

                                <div class="text-nowrap">

                                    <span class="small text-muted">
                                        Mulai:
                                    </span>

                                    {{ $itemVersi->tanggal_berlaku?->format('d-m-Y') ?? '—' }}

                                </div>

                                <div class="text-nowrap mt-1">

                                    <span class="small text-muted">
                                        Berakhir:
                                    </span>

                                    {{ $itemVersi->tanggal_berakhir?->format('d-m-Y') ?? '—' }}

                                </div>

                            </td>

                            {{-- Status verifikasi --}}
                            <td>

                                @switch($itemVersi->status_verifikasi)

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
                                            {{ $itemVersi->status_verifikasi }}
                                        </span>

                                @endswitch

                            </td>

                            {{-- Status keaktifan --}}
                            <td>

                                @if ($itemVersi->is_active)

                                    <span class="badge text-bg-success">
                                        Aktif
                                    </span>

                                @else

                                    <span class="badge text-bg-secondary">
                                        Nonaktif
                                    </span>

                                @endif

                            </td>

                            {{-- Navigasi antarversi --}}
                            <td>

                                @if ($itemVersi->is($skj))

                                    <span class="badge
                                                 text-bg-primary
                                                 text-wrap">

                                        <i class="bi bi-check-circle me-1"></i>
                                        Sedang Ditampilkan

                                    </span>

                                @else

                                    <a href="{{ route('skj.show', $itemVersi) }}"
                                       class="btn btn-sm btn-outline-primary text-nowrap"
                                       aria-label="Lihat versi {{ $itemVersi->versi }}">

                                        <i class="bi bi-eye me-1"></i>
                                        Detail

                                    </a>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="7"
                                class="text-center text-muted py-4">

                                Belum tersedia riwayat versi SKJ.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="alert alert-info mt-3 mb-0">

            <i class="bi bi-info-circle me-1"></i>

            Versi tertinggi tidak otomatis menjadi
            standar kompetensi aktif. Status verifikasi
            dan keaktifan setiap versi ditampilkan secara terpisah.

        </div>

    </div>

</div>


{{-- Perbandingan isi antarversi SKJ --}}
<div class="card stat-card shadow-sm mb-4"
     id="perbandingan-versi">

    <div class="card-header bg-white py-3">

        <strong>
            <i class="bi bi-arrow-left-right me-1"></i>
            Perbandingan Isi Antarversi SKJ
        </strong>

    </div>

    <div class="card-body p-4">

        @if ($perbandingan !== null)

            {{-- Pemilihan versi pembanding --}}
            <form method="GET"
                  action="{{ route('skj.show', $skj) }}#perbandingan-versi"
                  class="mb-4">

                <div class="row g-3 align-items-end">

                    <div class="col-md-5">

                        <label class="form-label">
                            Versi yang Sedang Ditampilkan
                        </label>

                        <div class="form-control bg-light">
                            V{{ $skj->versi }} — {{ $skj->kode }}
                        </div>

                    </div>

                    <div class="col-md-5">

                        <label for="bandingkan_dengan"
                               class="form-label">
                            Versi Pembanding
                        </label>

                        <select id="bandingkan_dengan"
                                name="bandingkan_dengan"
                                class="form-select @error('bandingkan_dengan') is-invalid @enderror"
                                required>

                            @foreach ($opsiPembanding as $opsi)

                                <option value="{{ $opsi->id }}"
                                    @selected($pembanding?->is($opsi))>

                                    V{{ $opsi->versi }} — {{ $opsi->kode }}

                                </option>

                            @endforeach

                        </select>

                        @error('bandingkan_dengan')

                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>

                        @enderror

                    </div>

                    <div class="col-md-2 d-grid">

                        <button type="submit"
                                class="btn btn-primary">

                            <i class="bi bi-arrow-left-right me-1"></i>
                            Bandingkan

                        </button>

                    </div>

                </div>

            </form>

            {{-- Identitas pasangan versi --}}
            <div class="row g-3 mb-4">

                <div class="col-md-6">

                    <div class="border rounded bg-light p-3 h-100">

                        <div class="small text-muted mb-2">
                            Versi Lama
                        </div>

                        <span class="badge text-bg-secondary mb-2">
                            V{{ $versiLama->versi }}
                        </span>

                        <div class="fw-semibold text-break">
                            {{ $versiLama->kode }}
                        </div>

                        <div class="small text-muted mt-1">
                            {{ $versiLama->nama }}
                        </div>

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="border rounded bg-light p-3 h-100">

                        <div class="small text-muted mb-2">
                            Versi Baru
                        </div>

                        <span class="badge text-bg-primary mb-2">
                            V{{ $versiBaru->versi }}
                        </span>

                        <div class="fw-semibold text-break">
                            {{ $versiBaru->kode }}
                        </div>

                        <div class="small text-muted mt-1">
                            {{ $versiBaru->nama }}
                        </div>

                    </div>

                </div>

            </div>

            {{-- Ringkasan hasil perbandingan --}}
            @php
                $ringkasan = $perbandingan['ringkasan'];

                $kartuPerbandingan = [
                    [
                        'key' => 'atribut_berubah',
                        'label' => 'Atribut Berubah',
                        'class' => 'text-primary',
                    ],
                    [
                        'key' => 'ditambahkan',
                        'label' => 'Kompetensi Ditambah',
                        'class' => 'text-success',
                    ],
                    [
                        'key' => 'dihapus',
                        'label' => 'Kompetensi Dihapus',
                        'class' => 'text-danger',
                    ],
                    [
                        'key' => 'level_berubah',
                        'label' => 'Level Berubah',
                        'class' => 'text-warning-emphasis',
                    ],
                    [
                        'key' => 'tetap',
                        'label' => 'Kompetensi Tetap',
                        'class' => 'text-success',
                    ],
                    [
                        'key' => 'jumlah_baru',
                        'label' => 'Total Kompetensi Versi Baru',
                        'class' => 'text-dark',
                    ],
                ];
            @endphp

            <div class="row row-cols-2 row-cols-lg-3
                        row-cols-xxl-6 g-3 mb-4">

                @foreach ($kartuPerbandingan as $kartu)

                    <div class="col">

                        <div class="border rounded p-3 h-100">

                            <div class="small text-muted mb-2">

                                {{ $kartu['label'] }}

                            </div>

                            <div class="fs-3 fw-bold {{ $kartu['class'] }}">

                                {{ $ringkasan[$kartu['key']] }}

                            </div>

                        </div>

                    </div>

                @endforeach

            </div>

            {{-- Kesimpulan perubahan kompetensi --}}
            @if (
                $ringkasan['ditambahkan'] === 0
                && $ringkasan['dihapus'] === 0
                && $ringkasan['level_berubah'] === 0
            )

                <div class="alert alert-success">

                    <i class="bi bi-check-circle me-1"></i>

                    Tidak terdapat perubahan susunan
                    kompetensi maupun level standar
                    di antara kedua versi SKJ.

                </div>

            @else

                <div class="alert alert-warning">

                    <i class="bi bi-exclamation-triangle me-1"></i>

                    Terdapat perubahan susunan kompetensi
                    dan/atau level standar di antara
                    kedua versi SKJ.

                </div>

            @endif

            {{-- Perbandingan atribut --}}
            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-2 mb-3 mt-4">

                <h5 class="mb-0">
                    Perubahan Atribut dan Regulasi
                </h5>

                <span class="small text-muted">
                    {{ $ringkasan['atribut_berubah'] }} perubahan
                </span>

            </div>

            <div class="table-responsive mb-4">

                <table class="table table-bordered table-hover
                              align-middle mb-0">

                    <thead class="table-light">

                        <tr>

                            <th scope="col">
                                Atribut
                            </th>

                            <th scope="col">
                                V{{ $versiLama->versi }} — Sebelum
                            </th>

                            <th scope="col">
                                V{{ $versiBaru->versi }} — Sesudah
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($perbandingan['atribut'] as $atribut)

                            <tr>

                                <th scope="row"
                                    class="fw-semibold">

                                    {{ $atribut['label'] }}

                                </th>

                                <td class="text-break"
                                    style="white-space: pre-line;">{{ $atribut['lama'] !== '' ? $atribut['lama'] : '—' }}</td>

                                <td class="table-warning text-break"
                                    style="white-space: pre-line;">{{ $atribut['baru'] !== '' ? $atribut['baru'] : '—' }}</td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="3"
                                    class="text-center
                                           text-muted py-4">

                                    Tidak terdapat perubahan
                                    atribut SKJ.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Perbandingan kompetensi --}}
            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-2 mb-3">

                <h5 class="mb-0">
                    Perbandingan Standar Kompetensi
                </h5>

                <span class="small text-muted">

                    {{ $ringkasan['jumlah_lama'] }} kompetensi
                    <i class="bi bi-arrow-right mx-1"></i>
                    {{ $ringkasan['jumlah_baru'] }} kompetensi

                </span>

            </div>

            <div class="table-responsive">

                <table class="table table-bordered table-hover
                              align-middle mb-0">

                    <thead class="table-light">

                        <tr>

                            <th scope="col">No.</th>

                            <th scope="col">Kode</th>

                            <th scope="col">Nama Kompetensi</th>

                            <th scope="col" class="text-center">
                                Level V{{ $versiLama->versi }}
                            </th>

                            <th scope="col" class="text-center">
                                Level V{{ $versiBaru->versi }}
                            </th>

                            <th scope="col">
                                Perubahan
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($perbandingan['kompetensi'] as $item)

                            <tr @class([
                                'table-success' => $item['status'] === 'ditambahkan',
                                'table-danger' => $item['status'] === 'dihapus',
                                'table-warning' => $item['status'] === 'level_berubah',
                            ])>

                                <td>
                                    {{ $loop->iteration }}
                                </td>

                                <td class="fw-semibold text-nowrap">
                                    {{ $item['kode'] }}
                                </td>

                                <td>
                                    {{ $item['nama'] }}
                                </td>

                                {{-- Level lama --}}
                                <td class="text-center">

                                    @if ($item['level_lama'] !== null)

                                        <span class="badge
                                                     bg-light
                                                     text-dark
                                                     border">

                                            Level {{ $item['level_lama'] }}

                                        </span>

                                    @else

                                        —

                                    @endif

                                </td>

                                {{-- Level baru --}}
                                <td class="text-center">

                                    @if ($item['level_baru'] !== null)

                                        <span class="badge
                                                     bg-light
                                                     text-dark
                                                     border">

                                            Level {{ $item['level_baru'] }}

                                        </span>

                                    @else

                                        —

                                    @endif

                                </td>

                                {{-- Jenis perubahan --}}
                                <td>

                                    @switch($item['status'])

                                        @case('ditambahkan')

                                            <span class="badge text-bg-success">
                                                <i class="bi bi-plus-circle me-1"></i>
                                                Ditambahkan
                                            </span>

                                            @break

                                        @case('dihapus')

                                            <span class="badge text-bg-danger">
                                                <i class="bi bi-dash-circle me-1"></i>
                                                Dihapus
                                            </span>

                                            @break

                                        @case('level_berubah')

                                            @if (
                                                $item['level_lama'] !== null
                                                && $item['level_baru'] !== null
                                                && $item['level_baru'] > $item['level_lama']
                                            )

                                                <span class="badge text-bg-warning">
                                                    <i class="bi bi-arrow-up me-1"></i>
                                                    Level Naik
                                                </span>

                                            @elseif (
                                                $item['level_lama'] !== null
                                                && $item['level_baru'] !== null
                                                && $item['level_baru'] < $item['level_lama']
                                            )

                                                <span class="badge text-bg-warning">
                                                    <i class="bi bi-arrow-down me-1"></i>
                                                    Level Turun
                                                </span>

                                            @else

                                                <span class="badge text-bg-warning">
                                                    Level Berubah
                                                </span>

                                            @endif

                                            @break

                                        @default

                                            <span class="badge text-bg-success">
                                                <i class="bi bi-check me-1"></i>
                                                Tetap
                                            </span>

                                    @endswitch

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="6"
                                    class="text-center text-muted py-4">

                                    Tidak tersedia data kompetensi
                                    pada kedua versi.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Batasan perbandingan --}}
            <div class="alert alert-info mt-4 mb-0">

                <i class="bi bi-info-circle me-1"></i>

                Perbandingan menunjukkan perubahan atribut,
                susunan kompetensi, dan level yang dipersyaratkan
                pada setiap versi SKJ. Perubahan redaksi historis
                Kamus Kompetensi tidak tercakup.
                Hasil perbandingan tidak mengubah status
                verifikasi maupun keaktifan SKJ.

            </div>

        @else

            {{-- Belum terdapat versi pembanding --}}
            <div class="text-center text-muted py-4">

                <i class="bi bi-clock-history fs-2 d-block mb-3"></i>

                <h6>Belum Tersedia Versi Pembanding</h6>

                <p class="mb-0">
                    SKJ ini belum memiliki versi lain
                    dalam kelompok riwayat yang sama.
                </p>

            </div>

        @endif

    </div>

</div>

</div>
@endsection
