<!doctype html>
<html class="scroll-smooth" lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('description', 'Portal admin HIMAKA Logistik')">
    <title>@yield('title', 'Dashboard Admin — HIMAKA Logistik')</title>
    @include('partials.fonts', ['families' => 'family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800'])
    @vite(['resources/css/portal.css', 'resources/js/portal.js'])
</head>

<body
    class="bg-canvas font-body-md text-text-primary antialiased selection:bg-brand-subtle selection:text-brand-accent">
    @include('partials.dashboard-admin.sidebar')

    <div class="pl-[var(--sidebar-offset)] flex flex-col min-h-screen">
        @include('partials.dashboard-admin.header')
        <main class="w-full pt-16 bg-canvas flex-5">
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>

</html>
