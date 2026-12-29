<aside class="col-md-3 col-lg-2 sidebar si-sidebar">

    {{-- Tombol navigasi pada layar mobile --}}
    <button type="button"
            class="btn si-sidebar-toggle d-md-none"
            data-bs-toggle="collapse"
            data-bs-target="#siSidebarMenu"
            aria-expanded="false"
            aria-controls="siSidebarMenu">

        <span>
            <i class="bi bi-list me-2"></i>
            Menu Navigasi
        </span>

        <i class="bi bi-chevron-down si-sidebar-chevron"></i>

    </button>

    <div class="collapse d-md-block si-sidebar-menu"
         id="siSidebarMenu">

        {{-- Heading geometris --}}
        <div class="si-sidebar-heading">

            <span>MENU UTAMA</span>

        </div>

        <nav class="nav flex-column"
             aria-label="Navigasi sidebar">

            {{-- Dashboard --}}
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
               href="{{ route('dashboard') }}"
               @if(request()->routeIs('dashboard'))
                   aria-current="page"
               @endif>

                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>

            </a>

            <div class="menu-title">MASTER DATA</div>

            {{-- Master OPD --}}
            <a class="nav-link {{ request()->routeIs('opds.*') ? 'active' : '' }}"
               href="{{ route('opds.index') }}">

                <i class="bi bi-building"></i>
                <span>Master OPD</span>

            </a>

            {{-- Master PNS --}}
            <a class="nav-link {{ request()->routeIs('pns.*') ? 'active' : '' }}"
               href="{{ route('pns.index') }}">

                <i class="bi bi-people"></i>
                <span>Master PNS</span>

            </a>

            {{-- Master Jabatan --}}
            <a class="nav-link {{ request()->routeIs('jabatans.*') ? 'active' : '' }}"
               href="{{ route('jabatans.index') }}">

                <i class="bi bi-briefcase"></i>
                <span>Master Jabatan</span>

            </a>



            {{-- Kamus Kompetensi dan Master SKJ --}}
            @auth
                @if (auth()->user()->is_active &&
                    (auth()->user()->hasRole('super_admin') ||
                    auth()->user()->hasRole('operator')))

                    {{-- Kamus Kompetensi --}}
                    <a class="nav-link {{ request()->routeIs('kompetensi.*') ? 'active' : '' }}"
                       href="{{ route('kompetensi.index') }}">

                        <i class="bi bi-journal-bookmark"></i>
                        <span>Kamus Kompetensi</span>

                    </a>

                    {{-- Master SKJ --}}
                    <a class="nav-link {{ request()->routeIs('skj.*') ? 'active' : '' }}"
                       href="{{ route('skj.index') }}"
                       @if (request()->routeIs('skj.index'))
                           aria-current="page"
                       @endif>

                        <i class="bi bi-book"></i>
                        <span>Master SKJ</span>

                    </a>

                @endif
            @endauth

            <div class="menu-title">
                PENGEMBANGAN ASN
            </div>


            <span class="nav-link disabled"
                  aria-disabled="true">

                <i class="bi bi-clipboard-data"></i>
                <span>Profiling ASN</span>

            </span>

            <span class="nav-link disabled"
                  aria-disabled="true">

                <i class="bi bi-bar-chart"></i>
                <span>Analisis Gap</span>

            </span>

            <span class="nav-link disabled"
                  aria-disabled="true">

                <i class="bi bi-mortarboard"></i>
                <span>Pengembangan</span>

            </span>

            <span class="nav-link disabled"
                  aria-disabled="true">

                <i class="bi bi-file-earmark-text"></i>
                <span>Dokumen IDP</span>

            </span>

            <div class="menu-title">
                ADMINISTRASI
            </div>

            <span class="nav-link disabled"
                  aria-disabled="true">

                <i class="bi bi-gear"></i>
                <span>Pengaturan</span>

            </span>

        </nav>

    </div>

</aside>