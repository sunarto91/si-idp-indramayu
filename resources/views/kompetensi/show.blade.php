@extends('layouts.app')

@section('title', 'Detail Kompetensi')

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
                <a href="{{ route('kompetensi.index') }}">
                    Kamus Kompetensi
                </a>
            </li>

            <li class="breadcrumb-item active"
                aria-current="page">
                Detail Kompetensi
            </li>

        </ol>
    </nav>

    {{-- Header halaman --}}
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>
            <h4 class="mb-1">Detail Kompetensi</h4>

            <p class="text-muted mb-0">
                Informasi kompetensi, level,
                dan indikator perilaku.
            </p>
        </div>

        <a href="{{ route('kompetensi.index') }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>

    </div>

    {{-- Identitas kompetensi --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-white py-3">
            <strong>
                <i class="bi bi-book me-1"></i>
                Identitas Kompetensi
            </strong>
        </div>

        <div class="card-body p-4">

            <div class="row g-4">

                {{-- Kode kompetensi --}}
                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Kode Kompetensi
                    </div>

                    <div class="fw-semibold">
                        {{ $kompetensi->kode }}
                    </div>

                </div>

                {{-- Nama kompetensi --}}
                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Nama Kompetensi
                    </div>

                    <div class="fw-semibold">
                        {{ $kompetensi->nama }}
                    </div>

                </div>

                {{-- Jenis kompetensi --}}
                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Jenis Kompetensi
                    </div>

                    <div class="fw-semibold">

                        @if ($kompetensi->jenis === 'manajerial')
                            Manajerial
                        @elseif ($kompetensi->jenis === 'sosial_kultural')
                            Sosial Kultural
                        @else
                            {{ $kompetensi->jenis }}
                        @endif

                    </div>

                </div>

                {{-- Status kompetensi --}}
                <div class="col-md-6">

                    <div class="small text-muted mb-1">
                        Status Kompetensi
                    </div>

                    @if ($kompetensi->is_active)
                        <span class="badge bg-success">
                            Aktif
                        </span>
                    @else
                        <span class="badge bg-secondary">
                            Tidak Aktif
                        </span>
                    @endif

                </div>

                {{-- Sumber regulasi --}}
                <div class="col-12">

                    <div class="small text-muted mb-1">
                        Sumber Regulasi
                    </div>

                    <div class="fw-semibold">
                        {{ $kompetensi->sumber_regulasi ?? '-' }}
                    </div>

                </div>

                {{-- Definisi kompetensi --}}
                <div class="col-12">

                    <div class="small text-muted mb-1">
                        Definisi Kompetensi
                    </div>

                    <div style="white-space: pre-line;">{{ $kompetensi->definisi ?? '-' }}</div>

                </div>

            </div>

        </div>

    </div>

    {{-- Statistik level dan indikator --}}
    <div class="row g-3 mb-4">

        {{-- Total level kompetensi --}}
        <div class="col-md-6">

            <div class="card stat-card shadow-sm h-100">

                <div class="card-body p-4">

                    <i class="bi bi-bar-chart-steps fs-3 text-primary"></i>

                    <h2 class="fw-bold mt-2">
                        {{ $kompetensi->levelKompetensi->count() }}
                    </h2>

                    <p class="text-muted mb-0">
                        Total Level Kompetensi
                    </p>

                </div>

            </div>

        </div>

        {{-- Total indikator perilaku --}}
        <div class="col-md-6">

            <div class="card stat-card shadow-sm h-100">

                <div class="card-body p-4">

                    <i class="bi bi-list-check fs-3 text-success"></i>

                    <h2 class="fw-bold mt-2">
                        {{ $kompetensi->levelKompetensi->sum(
                            fn ($level) => $level->indikatorPerilaku->count()
                        ) }}
                    </h2>

                    <p class="text-muted mb-0">
                        Total Indikator Perilaku
                    </p>

                </div>

            </div>

        </div>

    </div>

    {{-- Judul bagian level --}}
    <div class="mb-3">

        <h5 class="mb-1">
            Level dan Indikator Perilaku
        </h5>

        <p class="text-muted mb-0">
            Deskripsi level kompetensi dan indikator
            perilaku pada masing-masing level.
        </p>

    </div>

    {{-- Daftar level kompetensi --}}
    @forelse ($kompetensi->levelKompetensi as $level)

        <div class="card shadow-sm mb-4">

            {{-- Header level --}}
            <div class="card-header bg-white py-3">

                <div class="d-flex flex-wrap justify-content-between
                            align-items-center gap-2">

                    <strong>
                        <i class="bi bi-bar-chart-steps me-1"></i>
                        Level {{ $level->level }}
                    </strong>

                    @if ($level->is_active)
                        <span class="badge bg-success">
                            Aktif
                        </span>
                    @else
                        <span class="badge bg-secondary">
                            Tidak Aktif
                        </span>
                    @endif

                </div>

            </div>

            <div class="card-body p-4">

                {{-- Deskripsi level --}}
                <div class="mb-4">

                    <div class="small text-muted mb-1">
                        Deskripsi Level
                    </div>

                    <div class="fw-semibold"
                         style="white-space: pre-line;">{{ $level->deskripsi ?? '-' }}</div>

                </div>

                {{-- Judul indikator perilaku --}}
                <div class="d-flex flex-wrap justify-content-between
                            align-items-center gap-2 mb-3">

                    <h6 class="mb-0">
                        Indikator Perilaku
                    </h6>

                    <span class="small text-muted">
                        {{ $level->indikatorPerilaku->count() }}
                        indikator
                    </span>

                </div>

                {{-- Tabel indikator perilaku --}}
                <div class="table-responsive">

                    <table class="table table-bordered table-hover
                                  align-middle mb-0">

                        <thead class="table-light">

                            <tr>
                                <th scope="col"
                                    class="text-center"
                                    style="width: 70px;">
                                    No.
                                </th>

                                <th scope="col"
                                    style="width: 120px;">
                                    Kode
                                </th>

                                <th scope="col">
                                    Deskripsi Indikator Perilaku
                                </th>

                                <th scope="col"
                                    class="text-center"
                                    style="width: 120px;">
                                    Status
                                </th>
                            </tr>

                        </thead>

                        <tbody>

                            @forelse ($level->indikatorPerilaku as $indikator)

                                <tr>

                                    {{-- Nomor urut --}}
                                    <td class="text-center">
                                        {{ $indikator->urutan }}
                                    </td>

                                    {{-- Kode indikator --}}
                                    <td class="text-nowrap">
                                        {{ $indikator->kode }}
                                    </td>

                                    {{-- Deskripsi indikator --}}
                                    <td style="white-space: pre-line;">{{ $indikator->deskripsi }}</td>

                                    {{-- Status indikator --}}
                                    <td class="text-center">

                                        @if ($indikator->is_active)
                                            <span class="badge bg-success">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="badge bg-secondary">
                                                Tidak Aktif
                                            </span>
                                        @endif

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="4"
                                        class="text-center text-muted py-4">

                                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>

                                        Belum ada indikator perilaku
                                        pada level ini.

                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    @empty

        <div class="card shadow-sm mb-4">

            <div class="card-body text-center text-muted py-5">

                <i class="bi bi-inbox fs-3 d-block mb-2"></i>

                Belum ada level kompetensi.

            </div>

        </div>

    @endforelse

    {{-- Informasi data referensi --}}
    <div class="alert alert-info mb-4">

        <i class="bi bi-info-circle me-1"></i>

        Kompetensi, level kompetensi, dan indikator perilaku
        merupakan data referensi dalam penyusunan
        Standar Kompetensi Jabatan (SKJ).
        Data pada halaman ini bersifat hanya baca.

    </div>

</div>
@endsection
