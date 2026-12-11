@extends('site.layout')
@php
    use App\Support\Seo;
    $path = '/tools/medication-schedule';
    $title = 'Free printable medication schedule maker | Mcare+';
    $description = 'Make a simple medicine timetable for morning, afternoon, evening and night. Print it or share it on WhatsApp. Free, no sign-up.';
    $faqs = [
        ['How do I make a medicine schedule for my parents?', 'List each medicine with its dose, tick the times of day it is taken, and note whether it is before or after food. Print the chart and keep it near the medicines, or share it with family on WhatsApp.'],
        ['Is anything I type saved?', 'No. The schedule is made in your browser and is not sent to us.'],
        ['Can I get alarms instead of a paper chart?', 'Yes. The Mcare+ app rings an alarm at each time, reads the reminder aloud in your language, and alerts family if a dose is missed.'],
    ];
    $tool = [
        '@type' => 'WebApplication',
        'name' => 'Medication schedule maker',
        'url' => Seo::url($path),
        'applicationCategory' => 'HealthApplication',
        'operatingSystem' => 'Any',
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'INR'],
        'publisher' => ['@id' => Seo::url('/#organization')],
    ];
@endphp
@section('meta')
    {!! Seo::metaTags($title, $description, $path) !!}
    {!! Seo::script([Seo::organization(), $tool, Seo::faq($faqs), Seo::breadcrumbs([['Home', '/'], ['Medication schedule', $path]])]) !!}
@endsection
@section('head')
    @include('site.seo._styles')
    <style>
        .row { display:grid; grid-template-columns:2fr 1fr auto 1fr auto; gap:8px; align-items:end; margin-bottom:10px; }
        .row input, .row select { max-width:none; }
        .times label { display:inline-block; font-weight:400; margin:0 8px 0 0; }
        .times input { width:auto; }
        @media (max-width:700px) { .row { grid-template-columns:1fr 1fr; } }
    </style>
@endsection
@section('content')
<div class="doc">
    <h1>Medication schedule maker</h1>
    <p class="answer">Make a clear medicine timetable in a minute: add each medicine, its dose, the times of day, and before or after food. Print it for the fridge or share it with family on WhatsApp. Nothing you type is saved or sent to us.</p>

    <div class="no-print">
        <label for="who">Schedule for (optional)</label>
        <input id="who" placeholder="e.g. Ammi">
        <h2>Medicines</h2>
        <div id="rows"></div>
        <p>
            <button class="btn alt" type="button" id="add">+ Add medicine</button>
            <button class="btn" type="button" id="make">Make schedule</button>
        </p>
    </div>

    <div id="out" hidden>
        <h2 id="outTitle">Medicine schedule</h2>
        <table class="plain" id="table"></table>
        <p class="no-print">
            <button class="btn" type="button" onclick="window.print()">Print</button>
            <a class="btn green" id="wa" href="#" rel="noopener">Share on WhatsApp</a>
        </p>
    </div>

    @include('site.seo._faq', ['faqs' => $faqs])
    @include('site.seo._apps')
    @include('site.seo._reviewer')
</div>
@endsection
@section('scripts')
<script>
(function () {
  var TIMES = ['Morning', 'Afternoon', 'Evening', 'Night'];
  var rows = document.getElementById('rows');
  function addRow() {
    var div = document.createElement('div');
    div.className = 'row';
    div.innerHTML =
      '<div><label>Medicine</label><input class="name" placeholder="e.g. Amlodipine 5 mg"></div>' +
      '<div><label>Dose</label><input class="dose" placeholder="1 tablet"></div>' +
      '<div class="times"><label style="display:block;font-weight:600">When</label>' +
      TIMES.map(function (t) { return '<label><input type="checkbox" value="' + t + '"> ' + t + '</label>'; }).join('') + '</div>' +
      '<div><label>Food</label><select class="food"><option>After food</option><option>Before food</option><option>With food</option><option>Any time</option></select></div>' +
      '<div><button class="btn alt" type="button" aria-label="Remove">×</button></div>';
    div.querySelector('button').addEventListener('click', function () { div.remove(); });
    rows.appendChild(div);
  }
  function cell(tag, text) { var c = document.createElement(tag); c.textContent = text; return c; }
  document.getElementById('add').addEventListener('click', addRow);
  document.getElementById('make').addEventListener('click', function () {
    var meds = Array.prototype.map.call(rows.children, function (r) {
      return {
        name: r.querySelector('.name').value.trim(),
        dose: r.querySelector('.dose').value.trim(),
        food: r.querySelector('.food').value,
        times: Array.prototype.filter.call(r.querySelectorAll('input[type=checkbox]'), function (c) { return c.checked; }).map(function (c) { return c.value; })
      };
    }).filter(function (m) { return m.name; });
    if (!meds.length) { return; }
    var who = document.getElementById('who').value.trim();
    document.getElementById('outTitle').textContent = who ? 'Medicine schedule for ' + who : 'Medicine schedule';
    var table = document.getElementById('table');
    table.innerHTML = '';
    var head = document.createElement('tr');
    ['Medicine', 'Dose'].concat(TIMES, ['Food']).forEach(function (h) { head.appendChild(cell('th', h)); });
    table.appendChild(head);
    var lines = [document.getElementById('outTitle').textContent];
    meds.forEach(function (m) {
      var tr = document.createElement('tr');
      tr.appendChild(cell('td', m.name));
      tr.appendChild(cell('td', m.dose));
      TIMES.forEach(function (t) { tr.appendChild(cell('td', m.times.indexOf(t) >= 0 ? '✔' : '')); });
      tr.appendChild(cell('td', m.food));
      table.appendChild(tr);
      lines.push('• ' + m.name + (m.dose ? ' (' + m.dose + ')' : '') + ': ' + (m.times.join(', ') || 'as advised') + ', ' + m.food.toLowerCase());
    });
    lines.push('', 'Get alarms for these in the Mcare+ app: {{ config('seo.apps.patient.play_url') }}');
    document.getElementById('wa').href = 'https://wa.me/?text=' + encodeURIComponent(lines.join('\n'));
    document.getElementById('out').hidden = false;
  });
  addRow();
})();
</script>
@endsection
