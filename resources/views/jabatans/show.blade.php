@extends('layouts.app')

@section('title', 'Detail Jabatan')

@section('content')
<div class="container-fluid">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="{{ url('/dashboard') }}">
                    Dashboard
                </a>
            </li>

            <li class="breadcrumb-item">
                <a href="{{ route('jabatans.index') }}">
                    Master Jabatan
                </a>
            </li>

            <li class="breadcrumb-item active" aria-current="page">
                Detail Jabatan
            </li>
        </ol>
    </nav>

    {{-- Header halaman --}}
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>
            <h4 class="mb-1">Detail Jabatan</h4>

            <p class="text-muted mb-0">
                Informasi dan riwayat penggunaan jabatan.
            </p>
        </div>

        <a href="{{ route('jabatans.index') }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>
    </div>

    {{-- Notifikasi --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show"
             role="alert">

            {{ session('success') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup">
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show"
             role="alert">

            {{ session('error') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup">
            </button>
        </div>
    @endif

    {{-- Identitas jabatan --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-white py-3">
            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-2">

                <strong>
                    <i class="bi bi-briefcase me-1"></i>
                    Identitas Jabatan
                </strong>


                <div class="d-flex flex-wrap align-items-center gap-2">

                    {{-- Tombol edit identitas jabatan --}}
                    @unless ($sudahDigunakan)
                        <a href="{{ route('jabatans.edit', $jabatan) }}"
                        class="btn btn-warning btn-sm">

                            <i class="bi bi-pencil-square me-1"></i>
                            Edit Jabatan
                        </a>
                    @endunless

                    {{-- Tombol aktivasi/deaktivasi --}}
                    @include('jabatans.partials.toggle-status', [
                        'jabatan' => $jabatan,
                    ])

                </div>


            </div>
        </div>

        <div class="card-body p-4">

            <div class="row g-4">

                {{-- Kode jabatan --}}
                <div class="col-md-6">
                    <div class="small text-muted mb-1">
                        Kode Jabatan
                    </div>

                    <div class="fw-semibold">
                        {{ $jabatan->kode }}
                    </div>
                </div>

                {{-- Nama jabatan --}}
                <div class="col-md-6">
                    <div class="small text-muted mb-1">
                        Nama Jabatan
                    </div>

                    <div class="fw-semibold">
                        {{ $jabatan->nama }}
                    </div>
                </div>

                {{-- Kelompok jabatan --}}
                <div class="col-md-6">
                    <div class="small text-muted mb-1">
                        Kelompok Jabatan
                    </div>

                    <div class="fw-semibold">
                        {{ $jabatan->kelompokJabatan?->nama ?? '-' }}
                    </div>
                </div>

                {{-- Level asesmen --}}
                <div class="col-md-6">
                    <div class="small text-muted mb-1">
                        Level Asesmen
                    </div>

                    <div class="fw-semibold">
                        {{ $jabatan->levelAsesmen?->nama ?? '-' }}
                    </div>
                </div>

                {{-- Status jabatan --}}
                <div class="col-md-6">
                    <div class="small text-muted mb-1">
                        Status Jabatan
                    </div>

                    @if ($jabatan->is_active)
                        <span class="badge bg-success">
                            Aktif
                        </span>
                    @else
                        <span class="badge bg-secondary">
                            Nonaktif
                        </span>
                    @endif
                </div>

                {{-- Status penguncian --}}
                <div class="col-md-6">
                    <div class="small text-muted mb-1">
                        Status Penguncian
                    </div>

                    @if ($sudahDigunakan)
                        <span class="badge bg-danger">
                            <i class="bi bi-lock-fill me-1"></i>
                            Terkunci
                        </span>
                    @else
                        <span class="badge bg-success">
                            <i class="bi bi-unlock me-1"></i>
                            Belum Terkunci
                        </span>
                    @endif
                </div>

                {{-- Tanggal dibuat --}}
                <div class="col-md-6">
                    <div class="small text-muted mb-1">
                        Tanggal Dibuat
                    </div>

                    <div>
                        {{ $jabatan->created_at?->format('d/m/Y H:i:s') ?? '-' }}
                    </div>
                </div>

                {{-- Tanggal diperbarui --}}
                <div class="col-md-6">
                    <div class="small text-muted mb-1">
                        Terakhir Diperbarui
                    </div>

                    <div>
                        {{ $jabatan->updated_at?->format('d/m/Y H:i:s') ?? '-' }}
                    </div>
                </div>

            </div>

            {{-- Informasi penguncian --}}
            @if ($sudahDigunakan)
                <div class="alert alert-warning mt-4 mb-0">
                    <i class="bi bi-lock-fill me-1"></i>

                    Identitas jabatan terkunci karena telah digunakan
                    dalam riwayat jabatan PNS.
                    Kode jabatan, nama jabatan, kelompok jabatan,
                    dan level asesmen tidak dapat diubah.
                </div>
            @else
                <div class="alert alert-info mt-4 mb-0">
                    <i class="bi bi-info-circle me-1"></i>

                    Jabatan ini belum digunakan dalam riwayat jabatan PNS.
                    Identitas jabatan masih dapat diubah.
                </div>
            @endif

        </div>
    </div>

    {{-- Statistik penggunaan jabatan --}}
    <div class="row g-3 mb-4">

        {{-- Total riwayat --}}
        <div class="col-md-4">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body p-4">

                    <i class="bi bi-people fs-3 text-primary"></i>

                    <h2 class="fw-bold mt-2">
                        {{ $jabatan->riwayat_jabatan_count }}
                    </h2>

                    <p class="text-muted mb-0">
                        Total Riwayat
                    </p>

                </div>
            </div>
        </div>

        {{-- Riwayat aktif --}}
        <div class="col-md-4">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body p-4">

                    <i class="bi bi-person-check fs-3 text-success"></i>

                    <h2 class="fw-bold mt-2">
                        {{ $jabatan->riwayat_aktif_count }}
                    </h2>

                    <p class="text-muted mb-0">
                        Riwayat Aktif
                    </p>

                </div>
            </div>
        </div>

        {{-- Riwayat sebelumnya --}}
        <div class="col-md-4">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body p-4">

                    <i class="bi bi-clock-history fs-3 text-secondary"></i>

                    <h2 class="fw-bold mt-2">
                        {{ $jabatan->riwayat_sebelumnya_count }}
                    </h2>

                    <p class="text-muted mb-0">
                        Riwayat Sebelumnya
                    </p>

                </div>
            </div>
        </div>

    </div>

    {{-- Riwayat penggunaan jabatan --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-white py-3">
            <strong>
                <i class="bi bi-clock-history me-1"></i>
                Riwayat Penggunaan Jabatan
            </strong>
        </div>

        <div class="card-body">

            <p class="small text-muted">
                Daftar riwayat jabatan PNS yang menggunakan jabatan ini,
                baik yang masih aktif maupun riwayat sebelumnya.
            </p>

            <div class="table-responsive">

                <table class="table table-bordered table-hover
                              align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center">No.</th>
                            <th scope="col">NIP</th>
                            <th scope="col">Nama PNS</th>
                            <th scope="col">OPD</th>
                            <th scope="col">TMT Jabatan</th>
                            <th scope="col">Tanggal Selesai</th>
                            <th scope="col" class="text-center">Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($riwayatPns as $riwayat)

                            <tr>

                                <td class="text-center">
                                    {{ $riwayatPns->firstItem() + $loop->index }}
                                </td>

                                <td class="text-nowrap">
                                    {{ $riwayat->pns?->nip ?? '-' }}
                                </td>

                                <td>
                                    {{ $riwayat->pns?->nama ?? '-' }}
                                </td>

                                <td>
                                    {{ $riwayat->opd?->nama_opd ?? '-' }}
                                </td>

                                <td class="text-nowrap">
                                    {{ $riwayat->tmt_jabatan?->format('d/m/Y') ?? '-' }}
                                </td>

                                <td class="text-nowrap">
                                    {{ $riwayat->tanggal_selesai?->format('d/m/Y') ?? '-' }}
                                </td>

                                <td class="text-center">

                                    @if ($riwayat->is_current)
                                        <span class="badge bg-success">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            Riwayat
                                        </span>
                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="7"
                                    class="text-center text-muted py-4">

                                    @if ($riwayatPns->total() === 0)

                                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>

                                        Jabatan ini belum digunakan
                                        dalam riwayat jabatan PNS.

                                    @else

                                        Tidak terdapat data pada halaman ini.

                                        <a href="{{ route('jabatans.show', $jabatan) }}"
                                           class="d-block mt-2">
                                            Kembali ke halaman pertama
                                        </a>

                                    @endif

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Pagination --}}
            @if ($riwayatPns->hasPages())
                <div class="mt-3">
                    {{ $riwayatPns->links() }}
                </div>
            @endif

        </div>
    </div>

</div>
@endsection
