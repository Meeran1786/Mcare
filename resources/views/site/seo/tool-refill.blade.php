@extends('site.layout')
@php
    use App\Support\Seo;
    $path = '/tools/refill-calculator';
    $title = 'Medicine refill date calculator (30, 60, 90 days) | Mcare+';
    $description = 'Free calculator: find the date your tablets run out and when to reorder a 30, 60 or 90 day prescription. No sign-up.';
    $faqs = [
        ['When should I refill a 30-day prescription?', 'Order about 5 days before the last tablet. For a 30-tablet strip taken once a day from 1 March, the last dose is on 30 March, so reorder around 25 March.'],
        ['How is the run-out date worked out?', 'Tablets you have, divided by tablets you take each day, gives the number of days. The last dose falls that many days after you start, counting the start day.'],
        ['Can an app remind me to refill?', 'Yes. Mcare+ counts your tablets as you take them and alerts you and your family a few days before you run out.'],
    ];
    $tool = [
        '@type' => 'WebApplication',
        'name' => 'Medicine refill date calculator',
        'url' => Seo::url($path),
        'applicationCategory' => 'HealthApplication',
        'operatingSystem' => 'Any',
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'INR'],
        'publisher' => ['@id' => Seo::url('/#organization')],
    ];
@endphp
@section('meta')
    {!! Seo::metaTags($title, $description, $path) !!}
    {!! Seo::script([Seo::organization(), $tool, Seo::faq($faqs), Seo::breadcrumbs([['Home', '/'], ['Refill calculator', $path]])]) !!}
@endsection
@section('head')
    @include('site.seo._styles')
@endsection
@section('content')
<div class="doc">
    <h1>Medicine refill date calculator</h1>
    <p class="answer">Enter how many tablets you have and how many you take each day. The calculator shows the date of your last dose and the date to reorder, 5 days earlier, so you never run out of a 30, 60 or 90 day prescription.</p>

    <form id="refill" class="no-print" onsubmit="return false">
        <label for="start">Start date (first tablet from this pack)</label>
        <input id="start" type="date" required>
        <label for="pack">Supply</label>
        <select id="pack">
            <option value="30">30 days</option>
            <option value="60">60 days</option>
            <option value="90">90 days</option>
            <option value="custom">I'll enter the tablet count</option>
        </select>
        <div id="customBox" hidden>
            <label for="tablets">Tablets you have</label>
            <input id="tablets" type="number" min="1" step="1" value="30">
        </div>
        <label for="perDay">Tablets per day</label>
        <input id="perDay" type="number" min="0.5" step="0.5" value="1">
        <p><button class="btn" type="button" id="calc">Calculate</button></p>
    </form>
    <div id="result" class="card" hidden aria-live="polite"></div>

    @include('site.seo._faq', ['faqs' => $faqs])
    @include('site.seo._apps')
    @include('site.seo._reviewer')
</div>
@endsection
@section('scripts')
<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var fmt = function (d) { return d.toLocaleDateString('en-IN', { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' }); };
  $('start').valueAsDate = new Date();
  $('pack').addEventListener('change', function () { $('customBox').hidden = this.value !== 'custom'; });
  $('calc').addEventListener('click', function () {
    var start = $('start').value ? new Date($('start').value + 'T00:00:00') : null;
    var perDay = parseFloat($('perDay').value);
    var pack = $('pack').value;
    var tablets = pack === 'custom' ? parseFloat($('tablets').value) : parseInt(pack, 10) * perDay;
    if (!start || !(perDay > 0) || !(tablets > 0)) { return; }
    var days = Math.floor(tablets / perDay);
    var last = new Date(start); last.setDate(last.getDate() + days - 1);
    var reorder = new Date(last); reorder.setDate(reorder.getDate() - 5);
    var out = $('result');
    out.hidden = false;
    out.innerHTML = '';
    [['Days of medicine', days + ' days'], ['Last dose', fmt(last)], ['Reorder by', fmt(reorder)]].forEach(function (row) {
      var p = document.createElement('p');
      var b = document.createElement('strong');
      b.textContent = row[0] + ': ';
      p.appendChild(b);
      p.appendChild(document.createTextNode(row[1]));
      out.appendChild(p);
    });
  });
})();
</script>
@endsection
