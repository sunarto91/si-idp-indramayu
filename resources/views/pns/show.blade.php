
@extends('layouts.app')

@section('title', 'Detail Profil PNS')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Detail Profil PNS</h4>
            <p class="text-muted mb-0">
                Identitas dan riwayat kepegawaian.
            </p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('pns.edit', $pegawai) }}"
               class="btn btn-warning">
                <i class="bi bi-pencil-square me-1"></i>
                Edit Identitas
            </a>

            <a href="{{ route('pns.index') }}"
               class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close"></button>
        </div>
    @endif

    {{-- IDENTITAS PNS --}}
    <div class="card mb-4">
        <div class="card-header bg-white">
            <strong>Identitas PNS</strong>
        </div>

        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-6">
                    <small class="text-muted">NIP</small>
                    <div class="fw-semibold">
                        {{ $pegawai->nip }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Nama PNS</small>
                    <div class="fw-semibold">
                        {{ $pegawai->nama }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Jenis Kelamin</small>
                    <div>
                        {{ match($pegawai->jenis_kelamin) {
                            'L' => 'Laki-laki',
                            'P' => 'Perempuan',
                            default => '-'
                        } }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Status Kepegawaian</small>
                    <div>
                        {{ $pegawai->status_kepegawaian ?: '-' }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">TMT CPNS</small>
                    <div>
                        {{ $pegawai->tmt_cpns
                            ? \Illuminate\Support\Carbon::parse($pegawai->tmt_cpns)->format('d/m/Y')
                            : '-' }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">TMT PNS</small>
                    <div>
                        {{ $pegawai->tmt_pns
                            ? \Illuminate\Support\Carbon::parse($pegawai->tmt_pns)->format('d/m/Y')
                            : '-' }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Status Data</small>
                    <div>
                        @if ($pegawai->is_active)
                            <span class="badge bg-success">Aktif</span>
                        @else
                            <span class="badge bg-secondary">Nonaktif</span>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>


    {{-- RIWAYAT JABATAN --}}
    <div class="card mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Riwayat Jabatan</strong>

            <a href="{{ route('pns.riwayat-jabatan.create', $pegawai) }}"
               class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i>
                Tambah Perubahan Jabatan
            </a>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Jabatan</th>
                            <th>Kelompok Jabatan</th>
                            <th>Level Asesmen</th>
                            <th>OPD</th>
                            <th>TMT Jabatan</th>
                            <th>Tanggal Selesai</th>
                            <th>Jenis Perubahan</th>
                            <th>Status Jabatan</th>
                            <th>Verifikasi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($pegawai->riwayatJabatan as $riwayat)
                            <tr>
                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    {{ $riwayat->jabatan?->nama ?? '-' }}
                                </td>

                                <td>
                                    {{ $riwayat->kelompokJabatan?->nama ?? '-' }}
                                </td>

                                <td>
                                    {{ $riwayat->levelAsesmen?->nama ?? '-' }}
                                </td>

                                <td>
                                    {{ $riwayat->opd?->nama_opd ?? '-' }}
                                </td>

                                <td>
                                    {{ $riwayat->tmt_jabatan?->format('d/m/Y') ?? '-' }}
                                </td>

                                <td>
                                    {{ $riwayat->tanggal_selesai?->format('d/m/Y') ?? '-' }}
                                </td>

                                <td>
                                    {{ $riwayat->jenis_perubahan
                                        ? ucwords(str_replace('_', ' ', $riwayat->jenis_perubahan))
                                        : '-' }}
                                </td>

                                <td>
                                    @if ($riwayat->is_current)
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Riwayat</span>
                                    @endif
                                </td>

                                <td>
                                    @if ($riwayat->status_verifikasi === 'terverifikasi')
                                        <span class="badge bg-success">
                                            Terverifikasi
                                        </span>
                                    @elseif ($riwayat->status_verifikasi === 'belum_diverifikasi')
                                        <span class="badge bg-warning text-dark">
                                            Belum Diverifikasi
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            {{ $riwayat->status_verifikasi
                                                ? ucwords(str_replace('_', ' ', $riwayat->status_verifikasi))
                                                : '-' }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10"
                                    class="text-center text-muted py-4">
                                    Belum ada riwayat jabatan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    {{-- RIWAYAT PANGKAT --}}
    <div class="card mb-4">
        <div class="card-header bg-white">
            <strong>Riwayat Pangkat/Golongan</strong>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Golongan</th>
                            <th>Nama Pangkat</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($pegawai->riwayatPangkat as $riwayat)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    {{ $riwayat->pangkatGolongan?->kode_golongan ?? '-' }}
                                </td>
                                <td>
                                    {{ $riwayat->pangkatGolongan?->nama_pangkat ?? '-' }}
                                </td>
                                <td>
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
                                <td colspan="4"
                                    class="text-center text-muted py-4">
                                    Belum ada riwayat pangkat/golongan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
