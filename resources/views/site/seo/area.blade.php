@extends('site.layout')
@php
    use App\Support\Seo;
    $where = $area['name'].', '.$city['name'];
    $path = '/medicine-delivery/'.$city['slug'].'/'.$area['slug'];
    $count = $area['pharmacies'];
    $pharmacyWord = \Illuminate\Support\Str::plural('pharmacy', $count);
    $title = "Medicine delivery in {$where} | Mcare+";
    $description = "Order prescription medicines in {$where} from {$count} verified local {$pharmacyWord}. Upload your prescription, approve the price, pay on delivery.";
    $faqs = [
        ["Can I get medicines delivered in {$where}?", "Yes. Mcare+ has {$count} verified partner {$pharmacyWord} in {$area['name']}. Upload your prescription in the Mcare+ app and a nearby pharmacy sends you a price to approve before it prepares your order."],
        ['Do I need a prescription?', 'Yes, for prescription medicines. Take a clear photo of your doctor\'s prescription and upload it in the Mcare+ app.'],
        ['How do I pay?', 'You pay the pharmacy in cash when your medicines are delivered.'],
        ['Can Mcare+ remind my parents to take their medicines?', 'Yes. Mcare+ rings a loud alarm and reads the reminder aloud in their language, and alerts you if a dose is missed for 30 minutes.'],
    ];
    $page = array_filter([
        '@type' => 'MedicalWebPage',
        'url' => Seo::url($path),
        'name' => $title,
        'about' => 'Prescription medicine delivery',
        'reviewedBy' => Seo::reviewerJsonLd(),
        'lastReviewed' => config('seo.reviewer.reviewed_on'),
    ]);
@endphp
@section('meta')
    {!! Seo::metaTags($title, $description, $path) !!}
    {!! Seo::script(array_merge(
        [Seo::organization(), $page, Seo::faq($faqs), Seo::breadcrumbs([['Home', '/'], ['Medicine delivery', '/medicine-delivery'], [$city['name'], '/medicine-delivery/'.$city['slug']], [$area['name'], $path]])],
        $listed->map(fn ($p) => Seo::pharmacy($p, '/pharmacies/'.$city['slug'].'/'.$p->slug))->all()
    )) !!}
@endsection
@section('head')
    @include('site.seo._styles')
@endsection
@section('content')
<div class="doc">
    <p class="crumbs"><a href="/">Home</a> › <a href="/medicine-delivery">Medicine delivery</a> › <a href="/medicine-delivery/{{ $city['slug'] }}">{{ $city['name'] }}</a> › {{ $area['name'] }}</p>
    <h1>Medicine delivery in {{ $where }}</h1>
    <p class="answer">Mcare+ delivers prescription medicines in {{ $where }} through {{ $count }} verified local {{ $pharmacyWord }}. Upload a photo of your prescription in the Mcare+ app, approve the price the pharmacy sends, and pay cash when your medicines arrive. Mcare+ also reminds you to take each dose and to refill on time.</p>

    @if($listed->isNotEmpty())
        <h2>Partner pharmacies in {{ $area['name'] }}</h2>
        <div class="grid">
            @foreach($listed as $p)
                <a class="card" style="text-decoration:none" href="/pharmacies/{{ $city['slug'] }}/{{ $p->slug }}">
                    <h3>{{ $p->pharmacy_name }}</h3>
                    <span class="muted">{{ $p->address_line }}</span>
                </a>
            @endforeach
        </div>
    @endif

    <h2>How it works</h2>
    <ol>
        <li>Install Mcare+ and add your address in {{ $area['name'] }}.</li>
        <li>Upload your prescription. Send it to nearby pharmacies or pick one.</li>
        <li>Approve the price. The pharmacy prepares and delivers your order.</li>
    </ol>

    @include('site.seo._faq', ['faqs' => $faqs])
    @include('site.seo._apps')
    @include('site.seo._reviewer')
</div>
@endsection
