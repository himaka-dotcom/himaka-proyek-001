<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('description', 'Login admin HIMAKA Logistik')">
    <title>@yield('title', 'Login — HIMAKA Logistik')</title>

    @include('partials.fonts', ['families' => 'family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@500;600;700'])

    @vite(['resources/css/auth.css', 'resources/js/auth.js'])
</head>
<body class="bg-[#fafafa] font-body-md text-body-md text-[#111827] min-h-screen flex flex-col justify-between relative overflow-x-hidden antialiased">
    @yield('content')
</body>
</html>