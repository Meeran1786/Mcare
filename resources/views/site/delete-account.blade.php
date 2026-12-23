@extends('site.layout')
@php($biz = config('plans.business'))
@section('title', 'Delete your account')
@section('head')
<meta name="robots" content="noindex">
<style>
    .panel { border:1px solid var(--line); border-radius:12px; padding:20px; margin:20px 0; background:#fbfdff; }
    .panel label { font-weight:600; display:block; }
    .panel input[type=text], .panel input[inputmode] { width:100%; font-size:18px; padding:12px; border:1px solid var(--line); border-radius:10px; margin:6px 0 12px; }
    .btn { background:var(--brand); color:#fff; border:0; border-radius:10px; padding:12px 20px; font-size:16px; cursor:pointer; }
    .btn.red { background:#c62828; }
    .btn:disabled { opacity:.6; }
    .link { background:none; border:0; color:var(--brand); cursor:pointer; font-size:15px; padding:8px 0; }
    .msg { color:#c62828; min-height:1.4em; }
    .ok { background:#e8f5e9; border:1px solid #a5d6a7; border-radius:12px; padding:16px 20px; }
    .warn { background:#fff3e0; border-radius:10px; padding:12px 16px; }
    .hidden { display:none; }
    ol li, ul li { margin:4px 0; }
</style>
@endsection
@section('content')
<div class="doc">
    <h1>Delete your Mcare+ account</h1>
    <p>This page is for the <strong>Mcare+</strong> app (for patients and families) and the <strong>Mcare+ Partner</strong> app (for pharmacies), made by {{ $biz['legal_name'] }}. You can delete your account and its data here, without opening the app.</p>

    @if($deleted)
        <div class="ok" id="done">
            <strong>Your account has been deleted.</strong>
            <p style="margin:6px 0 0">You have been signed out of the app. You can sign up again later with the same phone number as a new account.</p>
        </div>
    @endif

    <h2>Delete it on this page</h2>
    <ol>
        <li>Enter the phone number you use to sign in to Mcare+ or Mcare+ Partner.</li>
        <li>Enter the 4-digit code we send to that number by SMS.</li>
        <li>Tick the box and tap <strong>Delete my account</strong>.</li>
    </ol>

    <div class="panel" id="panel">
        @if($user)
            <p>Signed in as <strong>{{ $user->mobile_number }}</strong> ({{ $user->role === 'vendor' ? 'Mcare+ Partner pharmacy account' : 'Mcare+ account' }}).</p>
            <form method="post" action="/delete-account/confirm" id="confirm-form">
                @csrf
                <p><label style="font-weight:normal"><input type="checkbox" name="confirm" value="1" required> I understand that this deletes my account and data for good. It cannot be undone.</label></p>
                @error('confirm')<p class="msg">{{ $message }}</p>@enderror
                <button class="btn red" type="submit">Delete my account</button>
            </form>
            <form method="post" action="/delete-account/cancel">@csrf<button class="link" type="submit">Cancel</button></form>
        @else
            <label for="mobile">Phone number</label>
            <input id="mobile" inputmode="numeric" autocomplete="tel" maxlength="15" placeholder="10-digit mobile number">
            <div id="otp-row" class="hidden">
                <label for="otp">Code from SMS</label>
                <input id="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="4" placeholder="4-digit code">
            </div>
            <p class="msg" id="msg"></p>
            <button class="btn" type="button" id="send">Send code</button>
            <button class="btn hidden" type="button" id="verify">Continue</button>
        @endif
    </div>

    <h2>Or delete it in the app</h2>
    <ul>
        <li><strong>Mcare+:</strong> open the app, go to <strong>Profile</strong>, tap <strong>Delete account</strong> and confirm.</li>
        <li><strong>Mcare+ Partner:</strong> open the app, go to <strong>Profile</strong>, tap <strong>Delete account</strong> and confirm.</li>
    </ul>
    <p>If you cannot receive the SMS code, message us on WhatsApp at <a href="{{ $biz['whatsapp_url'] }}">{{ $biz['phone'] }}</a> from the same number
        @if($biz['email'])
            or email <a href="mailto:{{ $biz['email'] }}">{{ $biz['email'] }}</a>
        @endif
        and we will delete the account within 7 days.</p>

    <h2>What is deleted straight away</h2>
    <ul>
        <li>Your name, phone number and email</li>
        <li>Saved addresses and location</li>
        <li>Uploaded prescriptions and their photos</li>
        <li>Medicine reminders, pill photos and dose history</li>
        <li>Family members, caregiver links and invite codes</li>
        <li>Notifications and device tokens used for alerts</li>
        <li>For pharmacies: owner name, shop photos, licence and GST documents, medicine list, and the shop is removed from the apps and the website</li>
    </ul>

    <h2>What we keep, and for how long</h2>
    <ul>
        <li>Records of past orders (date, items, amount, pharmacy) and plan payments, without your name or phone number. Indian tax and pharmacy rules require us to keep these, so we keep them for up to 8 years and then delete them.</li>
        <li>For pharmacies: the shop name and area stay on those past orders so patients' order history still makes sense.</li>
    </ul>
    <p class="warn"><strong>Important:</strong> deleting your account cannot be undone. Any paid plan on the account ends too.</p>
    <p class="muted">Deleting your account here also signs you out of the app on every phone.</p>
</div>
@endsection
@section('scripts')
@unless($user)
<script>
(function () {
    var token = document.querySelector('meta[name=csrf-token]').content;
    var $ = function (id) { return document.getElementById(id); };
    var mobile = $('mobile'), otp = $('otp'), msg = $('msg');

    function post(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(body || {})
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (j) {
                if (!r.ok || j.success === false) {
                    var m = j.message || (r.status === 429 ? 'Please wait a minute and try again.' : 'Something went wrong. Please try again.');
                    throw new Error(m);
                }
                return j;
            });
        });
    }

    $('send').addEventListener('click', function () {
        msg.textContent = '';
        $('send').disabled = true;
        post('/delete-account/send-otp', { mobile_number: mobile.value.trim() }).then(function () {
            $('otp-row').classList.remove('hidden');
            $('verify').classList.remove('hidden');
            $('send').textContent = 'Send again';
            otp.focus();
        }).catch(function (e) { msg.textContent = e.message; })
          .finally(function () { $('send').disabled = false; });
    });

    $('verify').addEventListener('click', function () {
        msg.textContent = '';
        post('/delete-account/verify-otp', { mobile_number: mobile.value.trim(), otp: otp.value.trim() })
            .then(function () { window.location.href = '/delete-account'; })
            .catch(function (e) { msg.textContent = e.message; });
    });
})();
</script>
@endunless
@endsection
