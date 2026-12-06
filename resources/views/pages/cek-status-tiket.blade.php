@extends('layouts.landing')

@section('title', 'Cek Status Pesanan & Tiket COD')

@section('content')
<div class="flex flex-col w-full">
    @include('partials.landing.cek-status.modals')
    @include('partials.landing.cek-status.order-created-modal')
    @include('partials.landing.cek-status.hero-search')
    @include('partials.landing.cek-status.result')
    @include('partials.landing.cek-status.status-guide')
    @include('partials.landing.cek-status.location')
    @include('partials.landing.cek-status.faq-helpdesk')
    @include('partials.landing.cek-status.cta')
</div>
@endsection

{{-- Interactions moved to resources/js/app.js --}}
