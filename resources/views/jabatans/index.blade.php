
@extends('layouts.app')

@section('title', 'Master Jabatan')

@section('content')
<div class="container-fluid">

    {{-- Judul halaman --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Master Jabatan</h4>

        <a href="{{ route('jabatans.create') }}"
           class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>
            Tambah Jabatan
        </a>
    </div>

    {{-- Ringkasan data jabatan --}}
    <div class="row mb-4">

        <div class="col-md-4 mb-3">
            <div class="card">
                <div class="card-body">
                    <h6>Total Jabatan</h6>
                    <h3>{{ $totalJabatan }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card">
                <div class="card-body">
                    <h6>Jabatan Aktif</h6>
                    <h3>{{ $jabatanAktif }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card">
                <div class="card-body">
                    <h6>Jabatan Tidak Aktif</h6>
                    <h3>{{ $jabatanNonaktif }}</h3>
                </div>
            </div>
        </div>

    </div>

    {{-- Notifikasi keberhasilan --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup">
            </button>
        </div>
    @endif

    {{-- Notifikasi kesalahan --}}
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup">
            </button>
        </div>
    @endif

    {{-- Pencarian dan filter --}}
    <form method="GET"
          action="{{ route('jabatans.index') }}"
          class="mb-3">

        <div class="row g-2">

            <div class="col-md-4">
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Cari kode atau nama jabatan..."
                    value="{{ $search }}"
                    aria-label="Cari jabatan"
                >
            </div>

            <div class="col-md-3">
                <select
                    name="kelompok_jabatan_id"
                    class="form-select"
                    aria-label="Kelompok jabatan"
                >
                    <option value="">
                        Semua Kelompok Jabatan
                    </option>

                    @foreach ($kelompokJabatan as $kelompok)
                        <option
                            value="{{ $kelompok->id }}"
                            @selected((string) $kelompokId === (string) $kelompok->id)
                        >
                            {{ $kelompok->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <select
                    name="status"
                    class="form-select"
                    aria-label="Status jabatan"
                >
                    <option value="">Semua Status</option>

                    <option value="1" @selected($status === '1')>
                        Aktif
                    </option>

                    <option value="0" @selected($status === '0')>
                        Tidak Aktif
                    </option>
                </select>
            </div>

            <div class="col-md-3">
                <div class="d-flex gap-2">

                    <button type="submit"
                            class="btn btn-primary">
                        <i class="bi bi-search me-1"></i>
                        Filter
                    </button>

                    <a href="{{ route('jabatans.index') }}"
                       class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </a>

                </div>
            </div>

        </div>

    </form>

    {{-- Tabel Master Jabatan --}}
    <div class="card">
        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Kode Jabatan</th>
                            <th>Nama Jabatan</th>
                            <th>Kelompok Jabatan</th>
                            <th>Level Asesmen</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($jabatans as $jabatan)

                            <tr>

                                <td>
                                    {{ $jabatans->firstItem() + $loop->index }}
                                </td>

                                <td>{{ $jabatan->kode }}</td>

                                <td>
                                    {{ $jabatan->nama }}

                                    @if ($jabatan->riwayat_jabatan_count > 0)
                                        <div class="small text-muted mt-1">
                                            <i class="bi bi-lock-fill me-1"></i>
                                            Atribut utama terkunci
                                        </div>
                                    @endif
                                        <div class="small text-muted mt-1">
                                            <i class="bi bi-people me-1"></i>
                                            {{ $jabatan->riwayat_aktif_count }} riwayat aktif
                                        </div>

                                </td>

                                <td>
                                    {{ $jabatan->kelompokJabatan?->nama ?? '-' }}
                                </td>

                                <td>
                                    {{ $jabatan->levelAsesmen?->nama ?? '-' }}
                                </td>

                                <td>
                                    @if ($jabatan->is_active)
                                        <span class="badge bg-success">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            Tidak Aktif
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <div class="d-flex flex-wrap gap-1">

                                        {{-- Tombol detail --}}
                                        <a href="{{ route('jabatans.show', $jabatan) }}"
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye me-1"></i>
                                            Detail
                                        </a>

                                        {{-- Tombol edit --}}
                                        @if ($jabatan->riwayat_jabatan_count === 0)

                                            <a href="{{ route('jabatans.edit', $jabatan) }}"
                                               class="btn btn-sm btn-warning">
                                                <i class="bi bi-pencil-square me-1"></i>
                                                Edit
                                            </a>

                                        @else

                                            <button type="button"
                                                    class="btn btn-sm btn-secondary"
                                                    disabled>
                                                <i class="bi bi-lock-fill me-1"></i>
                                                Terkunci
                                            </button>

                                            @endif

                                            {{-- Tombol aktivasi/deaktivasi --}}
                                            @include('jabatans.partials.toggle-status', [
                                                'jabatan' => $jabatan,
                                            ])

                                    </div>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="7"
                                    class="text-center text-muted py-4">

                                    @if ($search !== '' || filled($kelompokId) || filled($status))
                                        Tidak ada data jabatan yang sesuai dengan filter.
                                    @else
                                        Belum ada data jabatan.
                                    @endif

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Pagination --}}
            {{ $jabatans->links() }}

        </div>
    </div>

</div>
@endsection
