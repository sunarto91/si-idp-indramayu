<nav class="navbar navbar-custom si-navbar px-3 px-md-4 py-2"
     aria-label="Navigasi utama">

    <div class="container-fluid p-0 gap-3">

        {{-- Identitas aplikasi --}}
        <a class="navbar-brand si-navbar-brand"
           href="{{ route('dashboard') }}">

            <span class="si-navbar-symbol" aria-hidden="true">
                <i class="bi bi-bank"></i>
            </span>

            <span class="si-navbar-identity">

                <span class="si-navbar-title">
                    SI-IDP Indramayu
                </span>

                <span class="si-navbar-subtitle">
                    Individual Development Plan
                </span>

            </span>

        </a>

        {{-- Informasi pengguna dan logout --}}
        <div class="si-navbar-actions">

            <div class="si-navbar-user">

                <span class="si-navbar-user-icon"
                      aria-hidden="true">
                    <i class="bi bi-person-circle"></i>
                </span>

                <span class="si-navbar-user-name">
                    {{ auth()->user()->name }}
                </span>

            </div>

            <form action="{{ route('logout') }}"
                  method="POST">

                @csrf

                <button type="submit"
                        class="btn btn-outline-primary btn-sm si-navbar-logout">

                    <i class="bi bi-box-arrow-right me-1"></i>
                    Logout

                </button>

            </form>

        </div>

    </div>

</nav>