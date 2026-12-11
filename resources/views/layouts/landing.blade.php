<!doctype html>
<html class="scroll-smooth" lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('description', 'Layanan pemesanan kertas praktikum, modul, dan kertas grafik milimeter block untuk mahasiswa HIMATIF secara online dengan pengambilan COD di loket himpunan.')">
    <title>@yield('title', 'HIMATIF Logistik')</title>

    @include('partials.fonts', ['families' => 'family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface font-body-md text-body-md text-on-surface antialiased min-h-screen flex flex-col">
    @include('partials.landing.header')

    <main class="w-full pt-16 bg-surface flex-1 overflow-x-clip">
        @yield('content')
    </main>

    @include('partials.landing.footer')

    @stack('scripts')
</body>
</html>