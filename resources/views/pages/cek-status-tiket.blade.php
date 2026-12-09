@extends('layouts.landing')

@section('title', 'Cek Status Pesanan & Tiket COD')

@section('content')
<div class="flex flex-col w-full">
    @include('partials.landing.cek-status.hero-search')
    @include('partials.landing.cek-status.result')
    @include('partials.landing.cek-status.status-guide')
    @include('partials.landing.cek-status.location')
    @include('partials.landing.cek-status.faq-helpdesk')
    @include('partials.landing.cek-status.cta')
</div>
    @include('user.riwayat-pesanan.modals', [
        'qrPayload' => $order ? route('orders.lookup', [
            'code' => $order->code,
            'student_id' => $order->student_id,
        ]) : '',
        'qrOrderCode' => $order?->code,
    ])
@endsection

{{-- Interactions moved to resources/js/app.js --}}
