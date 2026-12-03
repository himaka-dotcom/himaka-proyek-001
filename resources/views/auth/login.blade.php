@extends('layouts.auth')

@section('title', 'Himaka Login')

@section('content')
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
        <div class="absolute inset-0 bg-[#fafafa]"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-gradient-to-tr from-slate-100 to-white rounded-full blur-3xl opacity-60 pointer-events-none"></div>
    </div>

    <main class="relative z-10 flex-1 flex items-center justify-center w-full px-margin md:px-margin-tablet lg:px-margin-desktop py-space-xl bg-transparent">
        <div class="flex flex-col w-full items-center justify-center">
            <div class="w-full max-w-[420px] bg-white rounded-[32px] border border-slate-100 shadow-[0_20px_50px_rgba(0,0,0,0.04)] px-8 py-10 relative flex flex-col items-center">
                <div class="w-14 h-14 rounded-2xl bg-slate-50 border border-slate-100/80 shadow-inner flex items-center justify-center mb-6 text-slate-400">
                    <svg class="w-8 h-8 animate-spin-slow" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="3.5"></circle>
                        <line x1="12" x2="12" y1="2" y2="5"></line>
                        <line x1="12" x2="12" y1="19" y2="22"></line>
                        <line x1="4.93" x2="7.05" y1="4.93" y2="7.05"></line>
                        <line x1="16.95" x2="19.07" y1="16.95" y2="19.07"></line>
                        <line x1="2" x2="5" y1="12" y2="12"></line>
                        <line x1="19" x2="22" y1="12" y2="12"></line>
                        <line x1="4.93" x2="7.05" y1="19.07" y2="16.95"></line>
                        <line x1="16.95" x2="19.07" y1="7.05" y2="4.93"></line>
                    </svg>
                </div>

                <div class="text-center mb-6 w-full">
                    <h1 class="font-headline-md text-2xl font-bold tracking-tight text-slate-900 mb-1.5">
                        Selamat datang kembali!
                    </h1>
                    <p class="font-body-md text-sm text-slate-500">
                        Kelola pemesanan &amp; inventaris HIMAKA
                    </p>
                </div>

                <div class="flex items-center justify-center gap-2 w-full rounded-full bg-rose-50 border border-rose-100 text-rose-600 px-4 py-2 mb-5 text-xs font-medium {{ $errors->any() ? '' : 'hidden' }}" id="login-error-banner" role="alert">
                    <span class="material-symbols-outlined text-[16px]">error</span>
                    <span>Email atau kata sandi salah</span>
                </div>

                <form method="POST" action="{{ route('login.attempt') }}" class="flex flex-col gap-3.5 w-full" id="admin-login-form" novalidate>
                    @csrf
                    <div class="w-full">
                        <input autocomplete="email" class="w-full bg-white text-slate-800 placeholder:text-slate-400 font-body-md text-sm rounded-xl px-4 py-3 border border-slate-200 focus:outline-none focus:border-slate-800 transition-colors shadow-sm" id="email" name="email" placeholder="Email admin" required type="email" value="{{ old('email') }}">
                    </div>
                    <div class="relative flex items-center w-full">
                        <input autocomplete="current-password" class="w-full bg-white text-slate-800 placeholder:text-slate-400 font-body-md text-sm rounded-xl pl-4 pr-11 py-3 border border-slate-200 focus:outline-none focus:border-slate-800 transition-colors shadow-sm" id="password" name="password" placeholder="Kata sandi" required type="password">
                        <button aria-label="Tampilkan atau sembunyikan kata sandi" class="absolute right-3 p-1 rounded text-slate-400 hover:text-slate-600 transition-colors flex items-center justify-center" id="toggle-password" type="button">
                            <span class="material-symbols-outlined text-[18px]" id="toggle-password-icon">visibility</span>
                        </button>
                    </div>

                    <div class="flex items-center justify-between text-xs px-1 pt-0.5 pb-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none text-slate-600 hover:text-slate-900 transition-colors">
                            <input class="w-3.5 h-3.5 rounded border-slate-300 text-black focus:ring-0 cursor-pointer" id="remember-me" name="remember-me" type="checkbox">
                            <span>Ingat saya</span>
                        </label>
                        <a class="font-medium text-slate-500 hover:text-slate-900 transition-colors" href="#lupa-kata-sandi">
                            Lupa kata sandi?
                        </a>
                    </div>

                    <button class="w-full bg-[#0a0a0c] hover:bg-black text-white font-medium text-sm py-3 px-6 rounded-full shadow-sm hover:shadow active:scale-[0.99] transition-all flex items-center justify-center cursor-pointer mt-1" type="submit">
                        <span>Masuk ke Sistem</span>
                    </button>

                    <div class="relative flex items-center justify-center my-3">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-slate-100"></div>
                        </div>
                        <span class="relative bg-white px-3 text-xs text-slate-400 font-normal">atau</span>
                    </div>

                    <button class="w-full bg-white hover:bg-slate-50 text-slate-800 font-medium text-sm py-2.5 px-6 rounded-full border border-slate-200 transition-colors flex items-center justify-center gap-2 shadow-xs cursor-pointer" type="button">
                        <span>Single sign-on (SSO)</span>
                    </button>
                </form>

                <p class="mt-8 text-center text-[11px] leading-relaxed text-slate-400 max-w-[300px]">
                    Dengan masuk, Anda menyetujui
                    <a href="#terms" class="underline hover:text-slate-600 transition-colors">Ketentuan Layanan</a>
                    dan
                    <a href="#privacy" class="underline hover:text-slate-600 transition-colors">Kebijakan Privasi</a>
                    HIMAKA.
                </p>
            </div>

            <div class="mt-space-lg flex flex-col items-center gap-1.5 text-center">
                <a class="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-slate-700 transition-colors" href="/">
                    <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>
        </div>
    </main>

    <footer class="relative z-10 w-full py-6 px-4 text-center text-slate-400 text-xs">
        © 2025 HIMAKA — Himpunan Mahasiswa Teknik Informatika. All rights reserved.
    </footer>
@endsection