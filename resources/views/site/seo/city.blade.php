@extends('site.layout')
@php
    use App\Support\Seo;
    $name = $city['name'];
    $path = '/medicine-delivery/'.$city['slug'];
    $title = "Medicine delivery in {$name} from local pharmacies | Mcare+";
    $description = "Get prescription medicines delivered in {$name} from {$city['pharmacies']} verified partner pharmacies. Reminders and refill alerts in 12 Indian languages.";
@endphp
@section('meta')
    {!! Seo::metaTags($title, $description, $path) !!}
    {!! Seo::script([Seo::organization(), Seo::breadcrumbs([['Home', '/'], ['Medicine delivery', '/medicine-delivery'], [$name, $path]])]) !!}
@endsection
@section('head')
    @include('site.seo._styles')
@endsection
@section('content')
<div class="doc">
    <p class="crumbs"><a href="/">Home</a> › <a href="/medicine-delivery">Medicine delivery</a> › {{ $name }}</p>
    <h1>Medicine delivery in {{ $name }}</h1>
    <p class="answer">Mcare+ has {{ $city['pharmacies'] }} verified partner {{ \Illuminate\Support\Str::plural('pharmacy', $city['pharmacies']) }} in {{ $name }}. Upload a photo of your prescription in the Mcare+ app, approve the price from a nearby licensed pharmacy, and get your medicines delivered at home. Pay cash on delivery.</p>
    <h2>Areas in {{ $name }}</h2>
    <div class="grid">
        @foreach($city['areas'] as $area)
            <a class="card" style="text-decoration:none" href="{{ $path }}/{{ $area['slug'] }}">
                <h3>{{ $area['name'] }}</h3>
                <span class="muted">{{ $area['pharmacies'] }} verified {{ \Illuminate\Support\Str::plural('pharmacy', $area['pharmacies']) }}</span>
            </a>
        @endforeach
    </div>
    @include('site.seo._apps')
</div>
@endsection
