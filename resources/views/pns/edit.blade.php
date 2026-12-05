
@extends('layouts.app')

@section('title', 'Edit Identitas PNS')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Edit Identitas PNS</h4>
            <p class="text-muted mb-0">
                Perbarui identitas dasar Pegawai Negeri Sipil.
            </p>
        </div>

        <a href="{{ route('pns.index') }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>
    </div>

    <div class="card">
        <div class="card-header bg-white">
            <strong>Identitas PNS</strong>
        </div>

        <div class="card-body">

            <form method="POST"
                  action="{{ route('pns.update', $pegawai) }}">

                @csrf
                @method('PUT')

                <div class="row g-3">

                    <!-- NIP -->
                    <div class="col-md-6">
                        <label for="nip" class="form-label">
                            NIP <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="nip"
                            id="nip"
                            class="form-control @error('nip') is-invalid @enderror"
                            value="{{ old('nip', $pegawai->nip) }}"
                            maxlength="18"
                            inputmode="numeric"
                            required
                        >

                        @error('nip')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <!-- Nama -->
                    <div class="col-md-6">
                        <label for="nama" class="form-label">
                            Nama PNS <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="nama"
                            id="nama"
                            class="form-control @error('nama') is-invalid @enderror"
                            value="{{ old('nama', $pegawai->nama) }}"
                            maxlength="255"
                            required
                        >

                        @error('nama')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <!-- Jenis Kelamin -->
                    <div class="col-md-6">
                        <label for="jenis_kelamin" class="form-label">
                            Jenis Kelamin
                        </label>

                        <select
                            name="jenis_kelamin"
                            id="jenis_kelamin"
                            class="form-select @error('jenis_kelamin') is-invalid @enderror"
                        >
                            <option value="">-- Pilih --</option>

                            <option value="L"
                                @selected(old('jenis_kelamin', $pegawai->jenis_kelamin) === 'L')>
                                Laki-laki
                            </option>

                            <option value="P"
                                @selected(old('jenis_kelamin', $pegawai->jenis_kelamin) === 'P')>
                                Perempuan
                            </option>
                        </select>

                        @error('jenis_kelamin')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <!-- Status Kepegawaian -->
                    <div class="col-md-6">
                        <label for="status_kepegawaian" class="form-label">
                            Status Kepegawaian
                        </label>

                        <input
                            type="text"
                            name="status_kepegawaian"
                            id="status_kepegawaian"
                            class="form-control @error('status_kepegawaian') is-invalid @enderror"
                            value="{{ old('status_kepegawaian', $pegawai->status_kepegawaian) }}"
                            maxlength="100"
                        >

                        @error('status_kepegawaian')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <!-- TMT CPNS -->
                    <div class="col-md-6">
                        <label for="tmt_cpns" class="form-label">
                            TMT CPNS
                        </label>

                        <input
                            type="date"
                            name="tmt_cpns"
                            id="tmt_cpns"
                            class="form-control @error('tmt_cpns') is-invalid @enderror"
                            value="{{ old('tmt_cpns', $pegawai->tmt_cpns ? \Illuminate\Support\Carbon::parse($pegawai->tmt_cpns)->format('Y-m-d') : '') }}"
                        >

                        @error('tmt_cpns')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <!-- TMT PNS -->
                    <div class="col-md-6">
                        <label for="tmt_pns" class="form-label">
                            TMT PNS
                        </label>

                        <input
                            type="date"
                            name="tmt_pns"
                            id="tmt_pns"
                            class="form-control @error('tmt_pns') is-invalid @enderror"
                            value="{{ old('tmt_pns', $pegawai->tmt_pns ? \Illuminate\Support\Carbon::parse($pegawai->tmt_pns)->format('Y-m-d') : '') }}"
                        >

                        @error('tmt_pns')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                </div>

                <div class="alert alert-info mt-4">
                    <i class="bi bi-info-circle me-1"></i>
                    Perubahan identitas tidak mengubah riwayat
                    jabatan, OPD, maupun pangkat/golongan PNS.
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">

                    <a href="{{ route('pns.index') }}"
                       class="btn btn-secondary">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>
    </div>

</div>
@endsection
