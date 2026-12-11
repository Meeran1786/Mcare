@extends('site.layout')
@php
    use App\Support\Seo;
    $title = 'Medicine delivery from local pharmacies | Mcare+ cities';
    $description = 'Cities and areas in India where verified Mcare+ partner pharmacies deliver prescription medicines to your door.';
    $path = '/medicine-delivery';
@endphp
@section('meta')
    {!! Seo::metaTags($title, $description, $path) !!}
    {!! Seo::script([Seo::organization(), Seo::breadcrumbs([['Home', '/'], ['Medicine delivery', $path]])]) !!}
@endsection
@section('head')
    @include('site.seo._styles')
@endsection
@section('content')
<div class="doc">
    <h1>Medicine delivery from local pharmacies</h1>
    <p class="answer">Mcare+ connects you with verified local pharmacies that deliver prescription medicines to your home. Upload your prescription in the app, approve the price, and pay on delivery. New cities are added as pharmacies join.</p>
    @forelse($coverage as $city)
        <h2><a href="/medicine-delivery/{{ $city['slug'] }}">{{ $city['name'] }}</a></h2>
        <p>
            @foreach($city['areas'] as $area)
                <a href="/medicine-delivery/{{ $city['slug'] }}/{{ $area['slug'] }}">{{ $area['name'] }}</a>@if(!$loop->last) · @endif
            @endforeach
        </p>
    @empty
        <p>Partner pharmacies are joining now. <a href="/for-pharmacies">Own a pharmacy? Join Mcare Partner.</a></p>
    @endforelse
    @include('site.seo._apps')
</div>
@endsection
