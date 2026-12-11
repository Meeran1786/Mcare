@extends('site.layout')
@php
    use App\Support\Seo;
    $title = 'Take your medical store online | Mcare Partner pharmacy app';
    $description = 'Free app for chemists and medical stores in India: get prescription orders from patients nearby, send a price for approval, and deliver. Join Mcare Partner with your drug licence.';
    $faqs = [
        ['How can I take my medical store online?', 'Download the Mcare Partner app from Google Play, register with your shop details and drug licence, and our team verifies your store. Once verified, patients near you can send you their prescriptions through the Mcare+ app.'],
        ['What does it cost to join Mcare Partner?', 'Joining and receiving orders is free. Optional paid plans are listed on maqsusi.care/plans.'],
        ['Which documents do I need?', 'Your retail drug licence, shop photos and your shop address with location. GST details can be added if you have them.'],
        ['How do orders work?', 'A patient uploads a prescription photo. You see it in the app, send the price, and start preparing only after the patient approves. Then you mark it out for delivery and delivered.'],
        ['Where is Mcare Partner available?', 'Pharmacies anywhere in India can register. Patients see verified pharmacies near their delivery address.'],
        ['Will my shop get its own web page?', 'Yes, if you choose to. Verified pharmacies can switch on a public page on maqsusi.care with their address, hours and location, so people searching nearby can find them.'],
    ];
    $path = '/for-pharmacies';
@endphp
@section('meta')
    {!! Seo::metaTags($title, $description, $path) !!}
    {!! Seo::script([Seo::organization(), Seo::apps()[1], Seo::faq($faqs), Seo::breadcrumbs([['Home', '/'], ['For pharmacies', $path]])]) !!}
@endsection
@section('head')
    @include('site.seo._styles')
@endsection
@section('content')
<div class="doc">
    <h1>Take your medical store online with Mcare Partner</h1>
    <p class="answer">Mcare Partner is a free app for chemists and medical stores in India. Patients nearby send you their prescriptions through the Mcare+ app, you send a price, and you prepare and deliver once they approve. Register with your drug licence; our team verifies every store before it gets orders.</p>

    <h2>What you get</h2>
    <div class="grid">
        <div class="card"><h3>Orders from patients nearby</h3><p>Prescriptions from Mcare+ users close to your shop, with the delivery address and photos.</p></div>
        <div class="card"><h3>Price approval first</h3><p>Send the price before you prepare. The patient approves in the app, so fewer cancelled orders.</p></div>
        <div class="card"><h3>Repeat refills</h3><p>Mcare+ tracks tablet counts and reminds patients to refill, which brings regular customers back.</p></div>
        <div class="card"><h3>A page on Google</h3><p>Opt in to a public page with your address, hours and map location on maqsusi.care.</p></div>
    </div>

    <h2>How to join</h2>
    <ol>
        <li>Download <strong>Mcare Partner</strong> from Google Play.</li>
        <li>Sign in with your mobile number and add your shop details and location.</li>
        <li>Upload your drug licence and shop photos.</li>
        <li>Our team verifies your store. You start getting orders after approval.</li>
    </ol>
    <p>
        <a class="btn green" href="{{ config('seo.apps.partner.play_url') }}" rel="noopener">Get Mcare Partner on Google Play</a>
        <a class="btn alt" href="{{ config('seo.whatsapp_url') }}" rel="noopener">Questions? WhatsApp {{ config('seo.phone') }}</a>
    </p>

    @include('site.seo._faq', ['faqs' => $faqs])
</div>
@endsection
