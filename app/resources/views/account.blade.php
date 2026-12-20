@extends('layout', ['title' => 'Account'])
@section('body')
<div class="stack narrow">
<div><h1>Account</h1><p class="hint">{{auth()->user()->name}} · {{auth()->user()->email}}</p></div>
@if(session('recovery'))
<section class="panel stack" aria-labelledby="codes-title">
<h2 id="codes-title">Save your recovery codes</h2>
<p class="hint">Each code signs you in once if you lose your phone. Store them somewhere safe, such as a password manager. They are shown only now.</p>
<ul class="recovery-codes">@foreach(session('recovery') as $code)<li><code>{{$code}}</code></li>@endforeach</ul>
<div class="row"><button type="button" class="soft" data-copy="{{implode("\n", session('recovery'))}}">Copy codes</button></div>
</section>
@endif
<section class="panel stack" id="setup" aria-labelledby="tfa-title">
<div class="row between"><h2 id="tfa-title">Two-factor sign-in</h2>
<span class="chip {{$enabled && $mode!=='off' ? 'ok' : ($required ? 'warn' : '')}}">{{$mode==='off' ? 'Turned off by administrators' : ($enabled ? 'On' : ($required ? 'Required' : 'Off'))}}</span></div>
<p class="hint">After your password, enter a six-digit code from an authenticator app on your phone, such as Google Authenticator, Microsoft Authenticator or 2FAS.</p>
@if($mode==='off')
<p>Administrators have turned two-factor sign-in off for this site.</p>
@elseif($pending)
<ol class="steps">
<li>Open your authenticator app, add an account and scan this QR code with your phone's camera.
<div class="setup-qr" role="img" aria-label="QR code for setting up EmWeBe in an authenticator app">{!! $qr !!}</div>
<details class="setup-manual"><summary>Can't scan? Enter a setup key instead</summary>
<p class="hint">Choose <strong>Enter a setup key</strong> in the app. Use the account name <strong>EmWeBe</strong> and the type <strong>Time based</strong>.</p>
<p class="setup-key"><code id="setupKey">{{trim(chunk_split($pending,4,' '))}}</code> <button type="button" class="soft" data-copy="{{$pending}}">Copy key</button></p>
<p class="hint">On this phone? <a href="{{$uri}}">Open in authenticator app</a></p></details></li>
<li>Enter the six-digit code the app shows.</li>
</ol>
<form class="row align-end" method="post" action="/portal/account/two-factor/confirm">@csrf
<label>Code from the app<input name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="7" autofocus></label>
<button class="btn">Turn on</button></form>
<form method="post" action="/portal/account/two-factor/cancel">@csrf<button class="textlink">Cancel setup</button></form>
@elseif(!$enabled)
@if($required)<p class="notice">Administrators must use two-factor sign-in on this site. Set it up to continue.</p>@endif
<form method="post" action="/portal/account/two-factor">@csrf<button class="btn">Set up two-factor sign-in</button></form>
@else
<p>On since {{auth()->user()->two_factor_confirmed_at->format('j M Y')}}. {{$left}} recovery {{$left===1?'code':'codes'}} left.</p>
<details class="stack"><summary>Create new recovery codes</summary>
<form class="row align-end" method="post" action="/portal/account/two-factor/recovery">@csrf
<label>Your password<input type="password" name="password" required autocomplete="current-password"></label>
<button class="soft">Create new codes</button></form></details>
@unless($required)
<details class="stack"><summary>Turn off two-factor sign-in</summary>
<form class="row align-end" method="post" action="/portal/account/two-factor">@csrf @method('delete')
<label>Your password<input type="password" name="password" required autocomplete="current-password"></label>
<button class="soft danger">Turn off</button></form></details>
@endunless
@endif
</section>
</div>
@endsection
