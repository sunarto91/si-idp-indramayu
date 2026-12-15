@extends('layouts.app')

@section('title', 'Edit Jabatan')

@section('content')

    @php
        $nilaiKode = old('kode', $jabatan->kode);
        $nilaiNama = old('nama', $jabatan->nama);

        $nilaiKelompok = old(
            'kelompok_jabatan_id',
            $jabatan->kelompok_jabatan_id
        );

        $nilaiLevel = old(
            'level_asesmen_id',
            $jabatan->level_asesmen_id
        );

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

            <li class="breadcrumb-item">
                <a href="{{ route('jabatans.show', $jabatan) }}">
                    Detail Jabatan
                </a>
            </li>

            <li class="breadcrumb-item active"
                aria-current="page">
                Edit Jabatan
            </li>

        </ol>
    </nav>

    {{-- Judul halaman --}}
    <div class="mb-4">

        <h3 class="fw-bold mb-1">
            Edit Jabatan
        </h3>

        <p class="text-muted mb-0">
            Formulir perubahan data utama jabatan PNS
        </p>

    </div>

    {{-- Notifikasi kesalahan --}}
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

    {{-- Informasi penguncian --}}
    @if ($sudahDigunakan)

        <div class="alert alert-warning">

            <h6 class="alert-heading fw-bold">
                <i class="bi bi-lock-fill me-1"></i>
                Identitas Jabatan Terkunci
            </h6>

            Jabatan ini telah digunakan dalam riwayat
            jabatan PNS. Kode jabatan, nama jabatan,
            kelompok jabatan, dan level asesmen
            tidak dapat diubah.

        </div>

    @endif

    {{-- Informasi referensi tidak valid --}}
    @if (! $referensiValid)

        <div class="alert alert-warning">

            <h6 class="alert-heading fw-bold">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Referensi Jabatan Tidak Valid
            </h6>

            <ul class="mb-2">

                @unless ($kelompokValid)

                    <li>
                        Kelompok jabatan tidak tersedia
                        atau sudah tidak aktif.
                    </li>

                @endunless

                @unless ($levelValid)

                    <li>
                        Level asesmen tidak tersedia
                        atau sudah tidak aktif.
                    </li>

                @endunless

                @if ($kelompokValid && $levelValid && ! $pemetaanValid)

                    <li>
                        Pemetaan kelompok jabatan dan
                        level asesmen sudah tidak sesuai
                        atau tidak aktif.
                    </li>

                @endif

            </ul>

            @if ($sudahDigunakan)

                Identitas tetap dipertahankan untuk
                menjaga integritas riwayat jabatan PNS.

            @else

                Silakan pilih referensi aktif yang sesuai
                sebelum menyimpan perubahan.

            @endif

        </div>

    @endif

    {{-- Formulir --}}
    <div class="card welcome-card shadow-sm">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">
                <i class="bi bi-briefcase me-2"></i>
                Data Jabatan
            </h5>

        </div>

        <div class="card-body p-4">

            @unless ($sudahDigunakan)

                <form action="{{ route('jabatans.update', $jabatan) }}"
                      method="POST"
                      id="formEditJabatan">

                    @csrf
                    @method('PUT')

            @endunless

            <div class="row g-3">

                {{-- Kode Jabatan --}}
                <div class="col-md-6">

                    <label for="kode" class="form-label">
                        Kode Jabatan

                        @unless ($sudahDigunakan)
                            <span class="text-danger">*</span>
                        @endunless

                    </label>

                    <input type="text"
                           id="kode"
                           name="kode"
                           class="form-control @error('kode') is-invalid @enderror"
                           value="{{ $sudahDigunakan ? $jabatan->kode : $kodeInput }}"
                           maxlength="100"
                           @readonly($sudahDigunakan)
                           required>

                    @unless ($sudahDigunakan)

                        @error('kode')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    @endunless

                </div>

                {{-- Nama Jabatan --}}
                <div class="col-md-6">

                    <label for="nama" class="form-label">
                        Nama Jabatan

                        @unless ($sudahDigunakan)
                            <span class="text-danger">*</span>
                        @endunless

                    </label>

                    <input type="text"
                           id="nama"
                           name="nama"
                           class="form-control @error('nama') is-invalid @enderror"
                           value="{{ $sudahDigunakan ? $jabatan->nama : $namaInput }}"
                           maxlength="255"
                           @readonly($sudahDigunakan)
                           required>

                    @unless ($sudahDigunakan)

                        @error('nama')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    @endunless

                </div>

                {{-- Kelompok Jabatan --}}
                <div class="col-md-6">

                    <label for="kelompok_jabatan_id"
                           class="form-label">

                        Kelompok Jabatan

                        @unless ($sudahDigunakan)
                            <span class="text-danger">*</span>
                        @endunless

                    </label>

                    @if ($sudahDigunakan)

                        <input type="text"
                               id="kelompok_jabatan_id"
                               class="form-control"
                               value="{{ $jabatan->kelompokJabatan?->nama ?? '-' }}"
                               readonly>

                    @else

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

                        @unless ($referensiValid)

                            <div class="form-text text-warning">

                                Referensi tersimpan:
                                {{ $jabatan->kelompokJabatan?->nama ?? '-' }}

                            </div>

                        @endunless

                        @error('kelompok_jabatan_id')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    @endif

                </div>

                {{-- Level Asesmen --}}
                <div class="col-md-6">

                    <label for="level_asesmen_id"
                           class="form-label">

                        Level Asesmen

                        @unless ($sudahDigunakan)
                            <span class="text-danger">*</span>
                        @endunless

                    </label>

                    @if ($sudahDigunakan)

                        <input type="text"
                               id="level_asesmen_id"
                               class="form-control"
                               value="{{ $jabatan->levelAsesmen?->nama ?? '-' }}"
                               readonly>

                    @else

                        <select id="level_asesmen_id"
                                name="level_asesmen_id"
                                class="form-select @error('level_asesmen_id') is-invalid @enderror"
                                required
                                disabled>

                            <option value="">
                                -- Pilih Level Asesmen --
                            </option>

                        </select>

                        <div id="levelHelp" class="form-text">

                            Level asesmen mengikuti pemetaan
                            kelompok jabatan.

                        </div>

                        @unless ($referensiValid)

                            <div class="form-text text-warning">

                                Referensi tersimpan:
                                {{ $jabatan->levelAsesmen?->nama ?? '-' }}

                            </div>

                        @endunless

                        @error('level_asesmen_id')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    @endif

                </div>

                {{-- Status Jabatan --}}
                <div class="col-md-6">

                    <label class="form-label">
                        Status Jabatan
                    </label>

                    <div>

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

                    <div class="form-text">
                        Status jabatan dikelola secara terpisah.
                    </div>

                </div>

                {{-- Status Penguncian --}}
                <div class="col-md-6">

                    <label class="form-label">
                        Status Penguncian
                    </label>

                    <div>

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

                </div>

            </div>

            {{-- Informasi integritas data --}}
            @unless ($sudahDigunakan)

                <div class="alert alert-info mt-4 mb-0">

                    <i class="bi bi-info-circle me-2"></i>

                    Pastikan kode, nama, kelompok jabatan,
                    dan level asesmen sudah benar.
                    Atribut utama jabatan tidak dapat diubah
                    setelah digunakan dalam riwayat jabatan PNS.

                </div>

            @endunless

            {{-- Tombol aksi --}}
            <hr class="my-4">

            <div class="d-flex flex-wrap justify-content-end gap-2">

                <a href="{{ route('jabatans.show', $jabatan) }}"
                   class="btn btn-secondary">

                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali

                </a>

                @unless ($sudahDigunakan)

                    <button type="submit"
                            id="btnSimpan"
                            class="btn btn-primary"
                            disabled>

                        <i class="bi bi-save me-1"></i>
                        Simpan Perubahan

                    </button>

                @endunless

            </div>

            @unless ($sudahDigunakan)

                </form>

            @endunless

        </div>

    </div>

@endsection

@unless ($sudahDigunakan)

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
                const levelAwal = {{ Illuminate\Support\Js::from($levelInput) }};

                const kelompokSelect = document.getElementById('kelompok_jabatan_id');
                const levelSelect = document.getElementById('level_asesmen_id');
                const levelHelp = document.getElementById('levelHelp');
                const btnSimpan = document.getElementById('btnSimpan');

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
                            'Silakan pilih kelompok jabatan aktif.';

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

                    // Selalu sediakan pilihan kosong.
                    tambahOpsi(
                        '',
                        '-- Pilih Level Asesmen --'
                    );

                    daftarLevel.forEach(function (item) {

                        tambahOpsi(
                            String(item.id),
                            item.nama
                        );
                    });

                    // Pulihkan pilihan hanya jika masih valid.
                    const pilihanValid = daftarLevel.some(function (item) {

                        return String(item.id) === String(levelTerpilih);
                    });

                    if (pilihanValid) {

                        levelSelect.value = String(levelTerpilih);

                        levelHelp.textContent =
                            'Level asesmen sesuai dengan pemetaan kelompok jabatan.';

                    } else {

                        // Jangan mengganti referensi secara otomatis.
                        levelSelect.value = '';

                        levelHelp.textContent =
                            'Silakan pilih level asesmen yang sesuai dengan jabatan.';
                    }

                    perbaruiTombolSimpan();
                }

                kelompokSelect.addEventListener('change', function () {

                    // Perubahan kelompok memerlukan pemilihan level kembali.
                    perbaruiLevel();
                });

                levelSelect.addEventListener('change', function () {

                    perbaruiTombolSimpan();
                });

                // Inisialisasi nilai tersimpan atau old input.
                perbaruiLevel(levelAwal);

            });
        </script>

    @endpush

@endunless
