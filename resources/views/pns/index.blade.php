
@extends('layouts.app')

@section('title', 'Master PNS')

@section('content')
<div class="container-fluid">

   
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Master PNS</h4>

    <a href="{{ route('pns.create') }}"
       class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i>
        Tambah PNS
    </a>
</div>


    <div class="row mb-4">

        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <h6>Total PNS</h6>
                    <h3>{{ $totalPns }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <h6>PNS Aktif</h6>
                    <h3>{{ $pnsAktif }}</h3>
                </div>
            </div>
        </div>

    </div>

    <form method="GET" action="{{ route('pns.index') }}"
          class="mb-3">

        <div class="input-group">

            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Cari NIP atau nama PNS..."
                value="{{ $search }}"
            >

            <button class="btn btn-primary" type="submit">
                Cari
            </button>

        </div>

    </form>

    <div class="card">
        <div class="card-body">

          
<div class="table-responsive">
    <table class="table table-bordered table-hover align-middle">

        <thead class="table-light">
            <tr>
                <th>No.</th>
                <th>NIP</th>
                <th>Nama PNS</th>
                <th>Jabatan Aktif</th>
                <th>Kelompok Jabatan</th>
                <th>OPD</th>
                <th>Pangkat/Golongan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($pns as $pegawai)

                @php
                    // Ambil riwayat jabatan yang aktif.
                    $jabatanAktif = $pegawai->jabatanAktif->first();

                    // Ambil riwayat pangkat yang aktif.
                    $pangkatAktif = $pegawai->pangkatAktif->first();
                @endphp

                <tr>
                    <td>
                        {{ $pns->firstItem() + $loop->index }}
                    </td>

                    <td>{{ $pegawai->nip }}</td>

                    <td>{{ $pegawai->nama }}</td>

                    <td>
                        {{ $jabatanAktif?->jabatan?->nama ?? '-' }}
                    </td>

                    <td>
                        {{ $jabatanAktif?->kelompokJabatan?->nama ?? '-' }}
                    </td>

                    <td>
                        {{ $jabatanAktif?->opd?->nama_opd ?? '-' }}
                    </td>

                    <td>
                        {{ $pangkatAktif?->pangkatGolongan?->kode_golongan ?? '-' }}
                    </td>

                    <td>
                        @if ($pegawai->is_active)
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

                        <a href="{{ route('pns.show', $pegawai) }}"
                        class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye me-1"></i>
                            Detail
                        </a>
                        <a href="{{ route('pns.edit', $pegawai) }}"
                        class="btn btn-sm btn-warning">
                            <i class="bi bi-pencil-square me-1"></i>
                            Edit
                        </a>
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="9"
                        class="text-center text-muted py-4">
                        Belum ada data PNS.
                    </td>
                </tr>

            @endforelse
        </tbody>

    </table>
</div>


            {{ $pns->links() }}

        </div>
    </div>

</div>
@endsection
