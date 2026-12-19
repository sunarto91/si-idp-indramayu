<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Login - SI-IDP Indramayu</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link href="{{ asset('css/si-idp.css') }}"
          rel="stylesheet">

</head>

<body class="si-login-page">

    <div class="si-login-wrapper">

        <div class="container py-4">

            <div class="row justify-content-center">

                <div class="col-lg-10 col-xl-9">

                    <div class="card si-login-card shadow-lg">

                        <div class="row g-0">

                            {{-- Panel identitas aplikasi --}}
                            <div class="col-md-6 si-login-brand">

                                <div class="si-login-brand-content">

                                    <div class="si-login-brand-icon"
                                         aria-hidden="true">

                                        <i class="bi bi-bank"></i>

                                    </div>

                                    <p class="si-login-government">

                                        Pemerintah Kabupaten Indramayu

                                    </p>

                                    <h1 class="si-login-brand-title">

                                        SI-IDP

                                    </h1>

                                    <h2 class="si-login-brand-subtitle">

                                        Sistem Informasi Individual
                                        Development Plan

                                    </h2>

                                    <hr class="si-login-brand-divider">

                                    <p class="si-login-description">

                                        Pengembangan kompetensi ASN
                                        yang terencana, terarah,
                                        dan berkelanjutan.

                                    </p>

                                    <small class="si-login-institution">

                                        Badan Kepegawaian dan
                                        Pengembangan Sumber Daya Manusia

                                    </small>

                                </div>

                                {{-- Aksen geometris --}}
                                <div class="si-login-geometry"
                                     aria-hidden="true">

                                    <span></span>

                                </div>

                            </div>

                            {{-- Panel formulir --}}
                            <div class="col-md-6 si-login-form-panel">

                                <h3 class="si-login-heading">

                                    Selamat Datang

                                </h3>

                                <p class="text-muted mb-4">

                                    Silakan masuk ke akun SI-IDP Anda.

                                </p>

                                <form action="{{ route('login.process') }}"
                                      method="POST">

                                    @csrf

                                    {{-- Email --}}
                                    <div class="mb-3">

                                        <label for="email"
                                               class="form-label">

                                            Alamat Email

                                        </label>

                                        <input
                                            type="email"
                                            id="email"
                                            name="email"
                                            class="form-control @error('email') is-invalid @enderror"
                                            value="{{ old('email') }}"
                                            placeholder="Masukkan email"
                                            autocomplete="username"
                                            required
                                            autofocus>

                                        @error('email')

                                            <div class="invalid-feedback">

                                                {{ $message }}

                                            </div>

                                        @enderror

                                    </div>

                                    {{-- Password --}}
                                    <div class="mb-4">

                                        <label for="password"
                                               class="form-label">

                                            Password

                                        </label>

                                        <input
                                            type="password"
                                            id="password"
                                            name="password"
                                            class="form-control @error('password') is-invalid @enderror"
                                            placeholder="Masukkan password"
                                            autocomplete="current-password"
                                            required>

                                        @error('password')

                                            <div class="invalid-feedback">

                                                {{ $message }}

                                            </div>

                                        @enderror

                                    </div>

                                    {{-- Tombol login --}}
                                    <button type="submit"
                                            class="btn btn-primary si-login-button w-100">

                                        <i class="bi bi-box-arrow-in-right me-2"></i>

                                        Masuk ke Sistem

                                    </button>

                                </form>

                                <hr class="my-4">

                                <p class="text-center text-muted small mb-0">

                                    &copy; {{ date('Y') }}

                                    SI-IDP Kabupaten Indramayu

                                </p>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</body>

</html>