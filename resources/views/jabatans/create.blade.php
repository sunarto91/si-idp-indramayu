
@extends('layouts.app')

@section('title', 'Tambah Jabatan')

@section('content')
    @php
        $nilaiKode = old('kode');
        $nilaiNama = old('nama');
        $nilaiKelompok = old('kelompok_jabatan_id');
        $nilaiLevel = old('level_asesmen_id');

        $kodeInput = is_string($nilaiKode)
            ? $nilaiKode
            : '';

        $namaInput = is_string($nilaiNama)
            ? $nilaiNama
            : '';

        $kelompokInput = is_scalar($nilaiKelompok)
            ? (string) $nilaiKelompok
            : '';

        $levelInput = is_scalar($nilaiLevel)
            ? (string) $nilaiLevel
            : '';
    @endphp

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">

            <li class="breadcrumb-item">
                <a href="{{ route('dashboard') }}">
                    Dashboard
                </a>
            </li>

            <li class="breadcrumb-item">
                <a href="{{ route('jabatans.index') }}">
                    Master Jabatan
                </a>
            </li>

            <li class="breadcrumb-item active"
                aria-current="page">
                Tambah Jabatan
            </li>

        </ol>
    </nav>

    {{-- Judul halaman --}}
    <div class="mb-4">
        <h3 class="fw-bold mb-1">Tambah Jabatan</h3>

        <p class="text-muted">
            Formulir penambahan data jabatan PNS
        </p>
    </div>

    {{-- Formulir --}}
    <div class="card welcome-card shadow-sm">

        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                <i class="bi bi-briefcase me-2"></i>
                Data Jabatan
            </h5>
        </div>

        <div class="card-body p-4">

            <form action="{{ route('jabatans.store') }}"
                  method="POST">

                @csrf

                <div class="row g-3">

                    {{-- Kode Jabatan --}}
                    <div class="col-md-6">

                        <label for="kode" class="form-label">
                            Kode Jabatan
                            <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               id="kode"
                               name="kode"
                               class="form-control @error('kode') is-invalid @enderror"
                               value="{{ $kodeInput }}"
                               maxlength="100"
                               placeholder="Masukkan kode jabatan"
                               required>

                        @error('kode')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    {{-- Nama Jabatan --}}
                    <div class="col-md-6">

                        <label for="nama" class="form-label">
                            Nama Jabatan
                            <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               id="nama"
                               name="nama"
                               class="form-control @error('nama') is-invalid @enderror"
                               value="{{ $namaInput }}"
                               maxlength="255"
                               placeholder="Masukkan nama jabatan"
                               required>

                        @error('nama')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    {{-- Kelompok Jabatan --}}
                    <div class="col-md-6">

                        <label for="kelompok_jabatan_id"
                               class="form-label">
                            Kelompok Jabatan
                            <span class="text-danger">*</span>
                        </label>

                        <select id="kelompok_jabatan_id"
                                name="kelompok_jabatan_id"
                                class="form-select @error('kelompok_jabatan_id') is-invalid @enderror"
                                required>

                            <option value="">
                                -- Pilih Kelompok Jabatan --
                            </option>

                            @foreach ($kelompokJabatan as $kelompok)

                                <option value="{{ $kelompok->id }}"
                                    @selected($kelompokInput === (string) $kelompok->id)>

                                    {{ $kelompok->nama }}

                                </option>

                            @endforeach

                        </select>

                        @error('kelompok_jabatan_id')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    {{-- Level Asesmen --}}
                    <div class="col-md-6">

                        <label for="level_asesmen_id"
                               class="form-label">
                            Level Asesmen
                            <span class="text-danger">*</span>
                        </label>

                        <select id="level_asesmen_id"
                                name="level_asesmen_id"
                                class="form-select @error('level_asesmen_id') is-invalid @enderror"
                                required
                                disabled>

                            <option value="">
                                -- Pilih Kelompok Jabatan Dahulu --
                            </option>

                        </select>

                        <div id="levelHelp"
                             class="form-text">

                            Level asesmen mengikuti pemetaan
                            kelompok jabatan.

                        </div>

                        @error('level_asesmen_id')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    {{-- Status Jabatan --}}
                    <div class="col-md-6">

                        <label class="form-label">
                            Status Jabatan
                        </label>

                        <div>
                            <span class="badge bg-success">
                                Aktif
                            </span>
                        </div>

                        <div class="form-text">
                            Jabatan baru otomatis berstatus aktif.
                        </div>

                    </div>

                </div>

                {{-- Informasi integritas data --}}
                <div class="alert alert-info mt-4 mb-0">

                    <i class="bi bi-info-circle me-2"></i>

                    Pastikan kode, nama, kelompok jabatan,
                    dan level asesmen sudah benar.
                    Atribut utama jabatan tidak dapat diubah
                    setelah digunakan dalam riwayat jabatan PNS.

                </div>

                {{-- Tombol aksi --}}
                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">

                    <a href="{{ route('jabatans.index') }}"
                       class="btn btn-secondary">

                        <i class="bi bi-arrow-left me-1"></i>
                        Kembali

                    </a>

                    <button type="submit"
                            id="btnSimpan"
                            class="btn btn-primary"
                            disabled>

                        <i class="bi bi-save me-1"></i>
                        Simpan Jabatan

                    </button>

                </div>

            </form>

        </div>

    </div>

@endsection

@push('scripts')

    @php
        $pemetaanLevel = $kelompokJabatan->mapWithKeys(function ($kelompok) {
            return [
                $kelompok->id => $kelompok->pemetaanLevel
                    ->map(function ($pemetaan) {
                        return [
                            'id' => $pemetaan->levelAsesmen->id,
                            'level' => $pemetaan->levelAsesmen->level,
                            'nama' => $pemetaan->levelAsesmen->nama,
                        ];
                    })
                    ->sortBy('level')
                    ->values(),
            ];
        });
    @endphp

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const pemetaanLevel = {{ Illuminate\Support\Js::from($pemetaanLevel) }};

            const kelompokSelect = document.getElementById('kelompok_jabatan_id');
            const levelSelect = document.getElementById('level_asesmen_id');
            const levelHelp = document.getElementById('levelHelp');
            const btnSimpan = document.getElementById('btnSimpan');

            const oldLevel = {{ Illuminate\Support\Js::from($levelInput) }};

            function tambahOpsi(value, label) {

                const option = document.createElement('option');

                option.value = value;
                option.textContent = label;

                levelSelect.appendChild(option);
            }

            function perbaruiTombolSimpan() {

                btnSimpan.disabled =
                    kelompokSelect.value === '' ||
                    levelSelect.value === '' ||
                    levelSelect.disabled;
            }

            function perbaruiLevel(levelTerpilih = '') {

                const kelompokId = kelompokSelect.value;

                levelSelect.replaceChildren();
                levelSelect.disabled = true;
                btnSimpan.disabled = true;

                // Kelompok jabatan belum dipilih.
                if (!kelompokId) {

                    tambahOpsi(
                        '',
                        '-- Pilih Kelompok Jabatan Dahulu --'
                    );

                    levelHelp.textContent =
                        'Level asesmen mengikuti pemetaan kelompok jabatan.';

                    return;
                }

                const daftarLevel = pemetaanLevel[kelompokId] || [];

                // Tidak tersedia pemetaan aktif.
                if (daftarLevel.length === 0) {

                    tambahOpsi(
                        '',
                        '-- Level Asesmen Tidak Tersedia --'
                    );

                    levelHelp.textContent =
                        'Belum tersedia pemetaan level asesmen aktif.';

                    return;
                }

                levelSelect.disabled = false;

                // Tersedia lebih dari satu pilihan.
                if (daftarLevel.length > 1) {

                    tambahOpsi(
                        '',
                        '-- Pilih Level Asesmen --'
                    );
                }

                // Menambahkan pilihan dari database.
                daftarLevel.forEach(function (item) {

                    tambahOpsi(
                        String(item.id),
                        item.nama
                    );
                });

                // Satu level dipilih secara otomatis.
                if (daftarLevel.length === 1) {

                    levelSelect.value = String(daftarLevel[0].id);

                    levelHelp.textContent =
                        'Level asesmen ditentukan otomatis berdasarkan kelompok jabatan.';

                } else {

                    levelHelp.textContent =
                        'Silakan pilih level asesmen yang sesuai dengan jabatan.';

                    // Memulihkan pilihan setelah validasi gagal.
                    const pilihanValid = daftarLevel.some(function (item) {

                        return String(item.id) === String(levelTerpilih);
                    });

                    if (pilihanValid) {

                        levelSelect.value = String(levelTerpilih);
                    }
                }

                perbaruiTombolSimpan();
            }

            kelompokSelect.addEventListener('change', function () {

                perbaruiLevel();
            });

            levelSelect.addEventListener('change', function () {

                perbaruiTombolSimpan();
            });

            // Inisialisasi saat halaman pertama kali dibuka.
            perbaruiLevel(oldLevel);

        });
    </script>

@endpush
