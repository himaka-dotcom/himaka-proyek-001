@extends('layouts.landing')

@section('title', 'Ketentuan COD & Pengambilan Berkas')

@section('content')
<div class="flex flex-col w-full">
    @include('partials.landing.ketentuan-cod.notification')
    @include('partials.landing.ketentuan-cod.hero')
    @include('partials.landing.ketentuan-cod.pillars')
    @include('partials.landing.ketentuan-cod.pipeline')
    @include('partials.landing.ketentuan-cod.pricing')
    @include('partials.landing.ketentuan-cod.location')
    @include('partials.landing.ketentuan-cod.faq')
    @include('partials.landing.ketentuan-cod.cta')
</div>
@endsection
