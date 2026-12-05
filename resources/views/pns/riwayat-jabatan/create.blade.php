@extends('layouts.app')

@section('title', 'Tambah Perubahan Jabatan')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Tambah Perubahan Jabatan</h4>
            <p class="text-muted mb-0">
                {{ $pn->nama }} — NIP {{ $pn->nip }}
            </p>
        </div>

        <a href="{{ route('pns.show', $pn) }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>
    </div>

    @if ($jabatan->isEmpty())
        <div class="alert alert-warning">
            Master Jabatan aktif belum tersedia. Perubahan jabatan belum dapat
            dicatat sampai data Jabatan ditambahkan.
        </div>
    @endif

    <div class="card">
        <div class="card-header bg-white">
            <strong>Data Perubahan Jabatan</strong>
        </div>

        <div class="card-body">
            @error('riwayat_jabatan')
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror

            <form method="POST"
                  action="{{ route('pns.riwayat-jabatan.store', $pn) }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="kelompok_jabatan_id" class="form-label">
                            Kelompok Jabatan <span class="text-danger">*</span>
                        </label>
                        <select
                            name="kelompok_jabatan_id"
                            id="kelompok_jabatan_id"
                            class="form-select @error('kelompok_jabatan_id') is-invalid @enderror"
                            required
                        >
                            <option value="">-- Pilih Kelompok Jabatan --</option>
                            @foreach ($kelompokJabatan as $kelompok)
                                <option
                                    value="{{ $kelompok->id }}"
                                    @selected((string) old('kelompok_jabatan_id') === (string) $kelompok->id)
                                >
                                    {{ $kelompok->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('kelompok_jabatan_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="jabatan_id" class="form-label">
                            Jabatan <span class="text-danger">*</span>
                        </label>
                        <select
                            name="jabatan_id"
                            id="jabatan_id"
                            class="form-select @error('jabatan_id') is-invalid @enderror"
                            required
                            disabled
                        >
                            <option value="">-- Pilih Jabatan --</option>
                            @foreach ($jabatan as $item)
                                <option
                                    value="{{ $item->id }}"
                                    data-kelompok-id="{{ $item->kelompok_jabatan_id }}"
                                    data-level-id="{{ $item->level_asesmen_id ?? '' }}"
                                    data-level-name="{{ $item->levelAsesmen?->nama ?? '' }}"
                                    @selected((string) old('jabatan_id') === (string) $item->id)
                                >
                                    {{ $item->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('jabatan_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Level Asesmen</label>
                        <input type="hidden" name="level_asesmen_id" id="level_asesmen_id">
                        <input
                            type="text"
                            id="level_asesmen_nama"
                            class="form-control"
                            value=""
                            placeholder="Otomatis mengikuti master Jabatan"
                            readonly
                        >
                        @error('level_asesmen_id')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="opd_id" class="form-label">
                            OPD <span class="text-danger">*</span>
                        </label>
                        <select
                            name="opd_id"
                            id="opd_id"
                            class="form-select @error('opd_id') is-invalid @enderror"
                            required
                        >
                            <option value="">-- Pilih OPD --</option>
                            @foreach ($opds as $opd)
                                <option
                                    value="{{ $opd->id }}"
                                    @selected((string) old('opd_id') === (string) $opd->id)
                                >
                                    {{ $opd->nama_opd }}
                                </option>
                            @endforeach
                        </select>
                        @error('opd_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="tmt_jabatan" class="form-label">
                            TMT Jabatan <span class="text-danger">*</span>
                        </label>
                        <input
                            type="date"
                            name="tmt_jabatan"
                            id="tmt_jabatan"
                            class="form-control @error('tmt_jabatan') is-invalid @enderror"
                            value="{{ old('tmt_jabatan') }}"
                            required
                        >
                        @error('tmt_jabatan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="jenis_perubahan" class="form-label">
                            Jenis Perubahan <span class="text-danger">*</span>
                        </label>
                        <select
                            name="jenis_perubahan"
                            id="jenis_perubahan"
                            class="form-select @error('jenis_perubahan') is-invalid @enderror"
                            required
                        >
                            <option value="">-- Pilih Jenis Perubahan --</option>
                            @foreach ([
                                'pengangkatan',
                                'promosi',
                                'mutasi',
                                'rotasi',
                                'demosi',
                                'penyesuaian',
                            ] as $jenis)
                                <option
                                    value="{{ $jenis }}"
                                    @selected(old('jenis_perubahan') === $jenis)
                                >
                                    {{ ucwords(str_replace('_', ' ', $jenis)) }}
                                </option>
                            @endforeach
                        </select>
                        @error('jenis_perubahan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="nomor_sk" class="form-label">Nomor SK</label>
                        <input
                            type="text"
                            name="nomor_sk"
                            id="nomor_sk"
                            class="form-control @error('nomor_sk') is-invalid @enderror"
                            value="{{ old('nomor_sk') }}"
                            maxlength="100"
                        >
                        @error('nomor_sk')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="tanggal_sk" class="form-label">Tanggal SK</label>
                        <input
                            type="date"
                            name="tanggal_sk"
                            id="tanggal_sk"
                            class="form-control @error('tanggal_sk') is-invalid @enderror"
                            value="{{ old('tanggal_sk') }}"
                        >
                        @error('tanggal_sk')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="keterangan" class="form-label">Keterangan</label>
                        <textarea
                            name="keterangan"
                            id="keterangan"
                            rows="3"
                            maxlength="1000"
                            class="form-control @error('keterangan') is-invalid @enderror"
                        >{{ old('keterangan') }}</textarea>
                        @error('keterangan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('pns.show', $pn) }}"
                       class="btn btn-secondary">
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="btn btn-primary"
                        @disabled($jabatan->isEmpty())
                    >
                        <i class="bi bi-save me-1"></i>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const kelompokSelect = document.getElementById('kelompok_jabatan_id');
        const jabatanSelect = document.getElementById('jabatan_id');
        const levelIdInput = document.getElementById('level_asesmen_id');
        const levelNamaInput = document.getElementById('level_asesmen_nama');

        function perbaruiPilihanJabatan() {
            const kelompokId = kelompokSelect.value;
            const pilihanJabatan = Array.from(jabatanSelect.options)
                .filter((option) => option.value !== '');

            pilihanJabatan.forEach((option) => {
                const sesuaiKelompok = option.dataset.kelompokId === kelompokId;
                option.hidden = !sesuaiKelompok;
                option.disabled = !sesuaiKelompok;
            });

            const jabatanTerpilih = jabatanSelect.selectedOptions[0];

            if (
                jabatanTerpilih
                && jabatanTerpilih.value !== ''
                && jabatanTerpilih.dataset.kelompokId !== kelompokId
            ) {
                jabatanSelect.value = '';
            }

            jabatanSelect.disabled = kelompokId === '';
            perbaruiLevelAsesmen();
        }

        function perbaruiLevelAsesmen() {
            const jabatanTerpilih = jabatanSelect.selectedOptions[0];

            levelIdInput.value = jabatanTerpilih?.dataset.levelId ?? '';
            levelNamaInput.value = jabatanTerpilih
                ? (jabatanTerpilih.dataset.levelName || 'Tidak ada level pada master Jabatan')
                : '';
        }

        kelompokSelect.addEventListener('change', perbaruiPilihanJabatan);
        jabatanSelect.addEventListener('change', perbaruiLevelAsesmen);

        perbaruiPilihanJabatan();
    });
</script>
@endsection