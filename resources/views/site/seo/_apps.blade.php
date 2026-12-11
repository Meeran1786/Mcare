<div class="card no-print" style="margin-top:24px">
    <h3>Get the free {{ config('seo.brand') }} app</h3>
    <p class="muted">Reminders with spoken alarms in 12 Indian languages, refill alerts, family alerts and doorstep delivery from verified pharmacies.</p>
    <a class="btn" href="{{ config('seo.apps.patient.play_url') }}" rel="noopener">Get {{ config('seo.brand') }} on Google Play</a>
    @if(config('seo.apps.patient.app_store_url'))
        <a class="btn alt" href="{{ config('seo.apps.patient.app_store_url') }}" rel="noopener">App Store</a>
    @endif
    <a class="btn alt" href="{{ config('seo.whatsapp_url') }}" rel="noopener">WhatsApp {{ config('seo.phone') }}</a>
</div>
