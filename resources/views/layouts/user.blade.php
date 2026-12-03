<!doctype html>
<html class="scroll-smooth" lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('description', 'Layanan pengguna HIMAKA.')">
    <title>@yield('title', 'HIMAKA')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-surface-canvas font-body-md text-body-md text-on-surface antialiased selection:bg-text-primary selection:text-surface">
    @include('partials.user.header')

    <main class="w-full flex-1">
        @yield('content')
    </main>

    @include('partials.user.footer')

    @stack('scripts')
</body>
</html>
