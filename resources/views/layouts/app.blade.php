<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', 'Dashboard') - SI-IDP Indramayu</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link href="{{ asset('css/si-idp.css') }}"
      rel="stylesheet">

    @stack('styles')

</head>

<body>

    <!-- Navbar -->
    @include('partials.navbar')

    <div class="container-fluid">

        <div class="row">

            <!-- Sidebar -->
            @include('partials.sidebar')

            <!-- Konten utama -->
            <main class="col-md-9 col-lg-10 p-4 main-content d-flex flex-column">

                @yield('content')

                <!-- Footer -->
                @include('partials.footer')

            </main>

        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @stack('scripts')

</body>
</html>
