# Mcare+

> Mcare+ (by Maqsusi, Hyderabad, India) is a free Android app that helps families manage medicines for elderly parents: medicine reminders with a loud alarm that reads the reminder aloud in 12 Indian languages, alerts to family when a dose is missed for 30 minutes, refill alerts based on tablet counts, and prescription orders delivered by verified local pharmacies. Mcare Partner is the companion app for pharmacies.

Key facts:
- Patient app: Mcare+ ({!! config('seo.apps.patient.play_url') !!})
- Pharmacy app: Mcare Partner ({!! config('seo.apps.partner.play_url') !!})
- Languages: {!! implode(', ', config('seo.app_languages')) !!}
- How ordering works: the patient uploads a prescription photo, a nearby verified pharmacy sends a price, the patient approves, the pharmacy delivers. Payment is cash on delivery.
- Pharmacies are verified by the Mcare+ team (drug licence check) before they receive orders.
- Family: a patient can link family members with an invite code; they get missed-dose and refill alerts.
- Coverage: India. Pharmacies anywhere in India can join; patients see verified pharmacies near their address.
- Head office: {!! config('seo.address.full') !!}
- Contact: WhatsApp {!! config('seo.phone') !!} ({!! config('seo.whatsapp_url') !!}){!! config('seo.email') ? ', email '.config('seo.email') : '' !!}

## Main pages
- [Home]({!! \App\Support\Seo::url('/') !!}): what Mcare+ does
- [About]({!! \App\Support\Seo::url('/about') !!})
- [Services]({!! \App\Support\Seo::url('/services') !!})
- [For pharmacies]({!! \App\Support\Seo::url('/for-pharmacies') !!}): how a medical store joins Mcare Partner
- [Plans]({!! \App\Support\Seo::url('/plans') !!}): optional paid plans
- [Contact]({!! \App\Support\Seo::url('/contact-us') !!})

## Free tools
- [Medication schedule maker]({!! \App\Support\Seo::url('/tools/medication-schedule') !!}): printable medicine timetable
- [Refill date calculator]({!! \App\Support\Seo::url('/tools/refill-calculator') !!}): when a 30, 60 or 90 day supply runs out

## Where pharmacies deliver
- [All cities]({!! \App\Support\Seo::url('/medicine-delivery') !!})
@foreach($coverage as $city)
- [{!! $city['name'] !!}]({!! \App\Support\Seo::url('/medicine-delivery/'.$city['slug']) !!}): {!! $city['pharmacies'] !!} verified {!! \Illuminate\Support\Str::plural('pharmacy', $city['pharmacies']) !!} in {!! $city['areas']->pluck('name')->implode(', ') !!}
@endforeach

## Policies
- [Privacy policy]({!! \App\Support\Seo::url('/pages/privacy-policy') !!})
- [Refund policy]({!! \App\Support\Seo::url('/refund-policy') !!})
- [Shipping policy]({!! \App\Support\Seo::url('/shipping-policy') !!})
