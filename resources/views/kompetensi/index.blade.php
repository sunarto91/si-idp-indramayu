@extends('layouts.app')

@section('title', 'Kamus Kompetensi')

@section('content')
<div class="container-fluid">

    {{-- Judul halaman --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Kamus Kompetensi</h4>

            <p class="text-muted mb-0">
                Referensi kompetensi manajerial dan sosial kultural ASN.
            </p>
        </div>
    </div>

    {{-- Ringkasan data kompetensi --}}
    <div class="row g-3 mb-4">

        {{-- Total kompetensi --}}
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6>Total Kompetensi</h6>
                    <h3 class="mb-0">
                        {{ $statistik['total'] }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Kompetensi manajerial --}}
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6>Kompetensi Manajerial</h6>
                    <h3 class="mb-0">
                        {{ $statistik['manajerial'] }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Kompetensi sosial kultural --}}
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6>Kompetensi Sosial Kultural</h6>
                    <h3 class="mb-0">
                        {{ $statistik['sosial_kultural'] }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Kompetensi aktif --}}
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h6>Kompetensi Aktif</h6>
                    <h3 class="mb-0 text-success">
                        {{ $statistik['aktif'] }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Kompetensi tidak aktif --}}
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h6>Kompetensi Tidak Aktif</h6>
                    <h3 class="mb-0 text-secondary">
                        {{ $statistik['nonaktif'] }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Total level kompetensi --}}
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h6>Total Level</h6>
                    <h3 class="mb-0">
                        {{ $statistik['level'] }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Total indikator perilaku --}}
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h6>Total Indikator Perilaku</h6>
                    <h3 class="mb-0">
                        {{ $statistik['indikator'] }}
                    </h3>
                </div>
            </div>
        </div>

    </div>

    {{-- Informasi kamus kompetensi --}}
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-1"></i>

        Kamus kompetensi merupakan data referensi
        yang digunakan dalam penyusunan Standar
        Kompetensi Jabatan (SKJ).
        Data pada halaman ini bersifat hanya baca.
    </div>

    {{-- Notifikasi kesalahan validasi --}}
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
    <form method="GET"
          action="{{ route('kompetensi.index') }}"
          class="mb-3">

        <div class="row g-2">

            {{-- Pencarian --}}
            <div class="col-md-4">
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Cari kode atau nama kompetensi..."
                    value="{{ $search }}"
                    maxlength="150"
                    aria-label="Cari kompetensi"
                >
            </div>

            {{-- Filter jenis kompetensi --}}
            <div class="col-md-3">
                <select
                    name="jenis"
                    class="form-select"
                    aria-label="Jenis kompetensi"
                >
                    <option value="">
                        Semua Jenis Kompetensi
                    </option>

                    <option value="manajerial"
                        @selected($jenis === 'manajerial')>
                        Manajerial
                    </option>

                    <option value="sosial_kultural"
                        @selected($jenis === 'sosial_kultural')>
                        Sosial Kultural
                    </option>
                </select>
            </div>

            {{-- Filter status --}}
            <div class="col-md-2">
                <select
                    name="status"
                    class="form-select"
                    aria-label="Status kompetensi"
                >
                    <option value="">Semua Status</option>

                    <option value="1"
                        @selected((string) $status === '1')>
                        Aktif
                    </option>

                    <option value="0"
                        @selected((string) $status === '0')>
                        Tidak Aktif
                    </option>
                </select>
            </div>

            {{-- Tombol filter dan reset --}}
            <div class="col-md-3">
                <div class="d-flex gap-2">

                    <button type="submit"
                            class="btn btn-primary">
                        <i class="bi bi-search me-1"></i>
                        Filter
                    </button>

                    <a href="{{ route('kompetensi.index') }}"
                       class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </a>

                </div>
            </div>

        </div>

    </form>

    {{-- Tabel kamus kompetensi --}}
    <div class="card">
        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th scope="col">No.</th>
                            <th scope="col">Kode Kompetensi</th>
                            <th scope="col">Nama Kompetensi</th>
                            <th scope="col">Jenis Kompetensi</th>
                            <th scope="col" class="text-center">
                                Jumlah Level
                            </th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($kompetensi as $item)

                            <tr>

                                {{-- Nomor urut --}}
                                <td>
                                    {{ $kompetensi->firstItem() + $loop->index }}
                                </td>

                                {{-- Kode kompetensi --}}
                                <td class="text-nowrap">
                                    {{ $item->kode }}
                                </td>

                                {{-- Nama kompetensi --}}
                                <td>
                                    {{ $item->nama }}
                                </td>

                                {{-- Jenis kompetensi --}}
                                <td>
                                    @if ($item->jenis === 'manajerial')
                                        Manajerial
                                    @elseif ($item->jenis === 'sosial_kultural')
                                        Sosial Kultural
                                    @else
                                        {{ $item->jenis }}
                                    @endif
                                </td>

                                {{-- Jumlah level --}}
                                <td class="text-center">
                                    {{ $item->level_kompetensi_count }}
                                </td>

                                {{-- Status kompetensi --}}
                                <td>
                                    @if ($item->is_active)
                                        <span class="badge bg-success">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            Tidak Aktif
                                        </span>
                                    @endif
                                </td>

                                {{-- Tombol detail --}}
                                <td>
                                    <a href="{{ route('kompetensi.show', $item) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i>
                                        Detail
                                    </a>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="7"
                                    class="text-center text-muted py-4">

                                    @if ($search !== '' || filled($jenis) || filled($status))

                                        Tidak ada data kompetensi
                                        yang sesuai dengan filter.

                                    @elseif ($kompetensi->total() > 0)

                                        Tidak terdapat data pada halaman ini.

                                        <a href="{{ route('kompetensi.index') }}"
                                           class="d-block mt-2">
                                            Kembali ke halaman pertama
                                        </a>

                                    @else

                                        Belum ada data kompetensi.

                                    @endif

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Pagination --}}
            @if ($kompetensi->hasPages())
                <div class="mt-3">
                    {{ $kompetensi->links() }}
                </div>
            @endif

        </div>
    </div>

</div>
@endsection
