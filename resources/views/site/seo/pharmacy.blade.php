@extends('site.layout')
@php
    use App\Support\Seo;
    $p = $pharmacy;
    $path = '/pharmacies/'.$citySlug.'/'.$p->slug;
    $place = trim($p->area.', '.Seo::cityName($citySlug), ', ');
    $title = "{$p->pharmacy_name}, {$place} | Mcare+ partner pharmacy";
    $description = "{$p->pharmacy_name} in {$place} is a verified Mcare+ partner pharmacy. Send your prescription through the Mcare+ app and get medicines delivered.";
    $hours = ($p->opening_time && $p->closing_time)
        ? \Illuminate\Support\Carbon::parse($p->opening_time)->format('g:i a').' to '.\Illuminate\Support\Carbon::parse($p->closing_time)->format('g:i a')
        : null;
    $photo = $p->photoUrls()[0] ?? null;
@endphp
@section('meta')
    {!! Seo::metaTags($title, $description, $path) !!}
    {!! Seo::script([Seo::organization(), Seo::pharmacy($p, $path), Seo::breadcrumbs([['Home', '/'], ['Medicine delivery', '/medicine-delivery'], [Seo::cityName($citySlug), '/medicine-delivery/'.$citySlug], [$p->pharmacy_name, $path]])]) !!}
@endsection
@section('head')
    @include('site.seo._styles')
@endsection
@section('content')
<div class="doc">
    <p class="crumbs"><a href="/">Home</a> › <a href="/medicine-delivery/{{ $citySlug }}">{{ Seo::cityName($citySlug) }}</a>@if($areaSlug) › <a href="/medicine-delivery/{{ $citySlug }}/{{ $areaSlug }}">{{ $p->area }}</a>@endif</p>
    <h1>{{ $p->pharmacy_name }}</h1>
    <p class="answer">{{ $p->pharmacy_name }} is a verified Mcare+ partner pharmacy in {{ $place }}. Send your prescription to this pharmacy through the Mcare+ app, approve the price, and get your medicines delivered.</p>
    @if($photo)
        <p><img src="{{ $photo }}" alt="{{ $p->pharmacy_name }}" style="max-width:100%;border-radius:12px" loading="lazy"></p>
    @endif
    <table class="plain">
        <tr><th>Address</th><td>{{ $p->address_line }}@if($p->landmark), {{ $p->landmark }}@endif, {{ $p->area }}, {{ $p->city }}, {{ $p->state }} {{ $p->pincode }}</td></tr>
        @if($hours)<tr><th>Hours</th><td>{{ $hours }}</td></tr>@endif
        <tr><th>Home delivery</th><td>{{ $p->is_delivery_available ? 'Yes' : 'Not right now' }}@if($p->delivery_radius_km) (up to {{ $p->delivery_radius_km }} km)@endif</td></tr>
        @if($p->service_pincodes)<tr><th>Delivers to PIN codes</th><td>{{ implode(', ', $p->service_pincodes) }}</td></tr>@endif
        <tr><th>Verification</th><td>Drug licence checked by the Mcare+ team</td></tr>
    </table>
    @if($p->latitude && $p->longitude)
        <p><a href="https://www.google.com/maps/search/?api=1&query={{ $p->latitude }},{{ $p->longitude }}" rel="noopener">Open in Google Maps</a></p>
    @endif
    @include('site.seo._apps')
</div>
@endsection
