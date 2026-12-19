@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

    {{-- Judul halaman --}}
    <div class="si-page-heading mb-4">

        <h3 class="fw-bold mb-1">
            Dashboard
        </h3>

        <p class="text-muted mb-0">
            Sistem Informasi Individual Development Plan
        </p>

    </div>

    {{-- Geometric welcome banner --}}
    <div class="card welcome-card si-dashboard-hero shadow-sm mb-4">

        <div class="si-hero-art" aria-hidden="true">
            <span></span>
        </div>

        <div class="card-body si-hero-content">

            <h4 class="si-hero-title">
                Selamat datang,
                {{ auth()->user()->name }}!
            </h4>

            <p class="text-muted mb-0">
                Selamat datang di Sistem Informasi
                Individual Development Plan
                Pemerintah Kabupaten Indramayu.
            </p>

        </div>

    </div>

    {{-- Statistik --}}
    <div class="row g-3 mb-4">

        {{-- Total OPD --}}
        <div class="col-sm-6 col-xl-3">

            <div class="card stat-card si-dashboard-stat shadow-sm">

                <div class="card-body p-4">

                    <div class="si-stat-header">

                        <span class="si-stat-label">
                            Total OPD
                        </span>

                        <span class="si-stat-icon-box">
                            <i class="bi bi-building"></i>
                        </span>

                    </div>

                    <h2 class="si-stat-value mb-0">
                        {{ $totalOpd }}
                    </h2>

                </div>

            </div>

        </div>

        {{-- OPD Aktif --}}
        <div class="col-sm-6 col-xl-3">

            <div class="card stat-card si-dashboard-stat shadow-sm">

                <div class="card-body p-4">

                    <div class="si-stat-header">

                        <span class="si-stat-label">
                            OPD Aktif
                        </span>

                        <span class="si-stat-icon-box">
                            <i class="bi bi-check-circle"></i>
                        </span>

                    </div>

                    <h2 class="si-stat-value mb-0">
                        {{ $totalOpdAktif }}
                    </h2>

                </div>

            </div>

        </div>

        {{-- Total PNS --}}
        <div class="col-sm-6 col-xl-3">

            <div class="card stat-card si-dashboard-stat shadow-sm">

                <div class="card-body p-4">

                    <div class="si-stat-header">

                        <span class="si-stat-label">
                            Total PNS
                        </span>

                        <span class="si-stat-icon-box">
                            <i class="bi bi-people"></i>
                        </span>

                    </div>

                    <h2 class="si-stat-value mb-0">—</h2>

                    <small class="text-muted">
                        Statistik belum tersedia
                    </small>

                </div>

            </div>

        </div>

        {{-- Dokumen IDP --}}
        <div class="col-sm-6 col-xl-3">

            <div class="card stat-card si-dashboard-stat shadow-sm">

                <div class="card-body p-4">

                    <div class="si-stat-header">

                        <span class="si-stat-label">
                            Dokumen IDP
                        </span>

                        <span class="si-stat-icon-box">
                            <i class="bi bi-file-earmark-text"></i>
                        </span>

                    </div>

                    <h2 class="si-stat-value mb-0">—</h2>

                    <small class="text-muted">
                        Statistik belum tersedia
                    </small>

                </div>

            </div>

        </div>

    </div>

    {{-- Informasi sistem --}}
    <div class="card si-information-card shadow-sm">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                Informasi Sistem
            </h5>

            <div class="si-information-item">

                <i class="bi bi-check-circle-fill text-success"></i>

                <span>
                    Modul Master OPD tersedia
                </span>

            </div>

            <div class="si-information-item">

                <i class="bi bi-check-circle-fill text-success"></i>

                <span>
                    Anda telah berhasil masuk ke SI-IDP
                </span>

            </div>

            <div class="si-information-item">

                <i class="bi bi-clock text-warning"></i>

                <span>
                    Modul lainnya sedang dalam pengembangan
                </span>

            </div>

        </div>

    </div>

@endsection