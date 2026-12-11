@php($reviewer = \App\Support\Seo::reviewer())
@if($reviewer)
    <p class="reviewed">
        Medically reviewed by <strong>{{ $reviewer['name'] }}</strong>@if($reviewer['credential']), {{ $reviewer['credential'] }}@endif
        @if($reviewer['registration']) (Reg. {{ $reviewer['registration'] }})@endif
        @if($reviewer['reviewed_on']) on {{ \Illuminate\Support\Carbon::parse($reviewer['reviewed_on'])->format('j M Y') }}@endif.
        This page is general information and not a substitute for advice from your doctor.
    </p>
@endif
