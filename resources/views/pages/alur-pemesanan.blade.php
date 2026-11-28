@extends('layouts.landing')

@section('title', 'Alur Pemesanan')

@section('content')
<div class="flex flex-col w-full">
    @include('partials.landing.alur-pemesanan.hero')
    @include('partials.landing.alur-pemesanan.pipeline')
    @include('partials.landing.alur-pemesanan.preview')
    @include('partials.landing.alur-pemesanan.visual')
    @include('partials.landing.alur-pemesanan.cta')
</div>
@endsection