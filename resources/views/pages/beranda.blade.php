@extends('layouts.landing')

@section('title', 'Beranda Himaka')

@section('content')
    <div class="flex flex-col w-full">
        @include('partials.landing.beranda.hero')
        @include('partials.landing.beranda.workflow')
        @include('partials.landing.beranda.guidelines')
        @include('partials.landing.beranda.catalog')
        @include('partials.landing.beranda.location')
        @include('partials.landing.beranda.faq')
        @include('partials.landing.beranda.cta')
    </div>
@endsection

{{-- Interactions moved to resources/js/app.js --}}