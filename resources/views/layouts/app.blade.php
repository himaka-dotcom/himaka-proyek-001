<body>
    @include('partials.landing.header') 
    <main>
        @yield('content')         
    </main>
    @include('partials.landing.footer')   
    @stack('scripts')             
</body>