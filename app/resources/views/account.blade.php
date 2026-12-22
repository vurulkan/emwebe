@extends('layout', ['title' => __('Account')])
@section('body')
<div class="stack narrow">
<div><h1>{{__('Account')}}</h1><p class="hint">{{auth()->user()->name}} · {{auth()->user()->email}}</p></div>
@if(\App\Language::many())
<form class="panel stack" id="language" method="post" action="/portal/account/language">@csrf
<h2>{{__('Language')}}</h2>
<p class="hint">{{__('Choose a language for the portal and email notifications.')}}</p>
<div class="row align-end"><label>{{__('Portal language')}}<select name="locale">@foreach(\App\Language::enabled() as $code)<option value="{{$code}}" lang="{{$code}}" @selected($code === app()->getLocale())>{{\App\Language::name($code)}}</option>@endforeach</select></label>
<button class="btn">{{__('Save language')}}</button></div>
</form>
@endif
@if(session('recovery'))
<section class="panel stack" aria-labelledby="codes-title">
<h2 id="codes-title">{{__('Save your recovery codes')}}</h2>
<p class="hint">{{__('If you lose your phone, you can use each code once to sign in. You won’t see these codes again. Save them somewhere safe, such as a password manager.')}}</p>
<ul class="recovery-codes">@foreach(session('recovery') as $code)<li><code>{{$code}}</code></li>@endforeach</ul>
<div class="row"><button type="button" class="soft" data-copy="{{implode("\n", session('recovery'))}}">{{__('Copy codes')}}</button></div>
</section>
@endif
<section class="panel stack" id="setup" aria-labelledby="tfa-title">
<div class="row between"><h2 id="tfa-title">{{__('Two-factor sign-in')}}</h2>
<span class="chip {{$enabled && $mode!=='off' ? 'ok' : ($required ? 'warn' : '')}}">{{__($mode==='off' ? 'Turned off by administrators' : ($enabled ? 'On' : ($required ? 'Required' : 'Off')))}}</span></div>
<p class="hint">{{__('After your password, enter a six-digit code from an authenticator app on your phone, such as Google Authenticator, Microsoft Authenticator or 2FAS.')}}</p>
@if($mode==='off')
<p>{{__('Administrators have turned two-factor sign-in off for this site.')}}</p>
@elseif($pending)
<ol class="steps">
<li>{{__('Open your authenticator app, add an account and scan this QR code with your phone’s camera.')}}
<div class="setup-qr" role="img" aria-label="{{__('QR code for setting up EmWeBe in an authenticator app')}}">{!! $qr !!}</div>
<details class="setup-manual"><summary>{{__('Can’t scan? Enter a setup key instead')}}</summary>
<p class="hint">{{\App\Language::rich('Choose <strong>Enter a setup key</strong> in the app. Use the account name <strong>EmWeBe</strong> and the type <strong>Time based</strong>.')}}</p>
<p class="setup-key"><code id="setupKey">{{trim(chunk_split($pending,4,' '))}}</code> <button type="button" class="soft" data-copy="{{$pending}}">{{__('Copy key')}}</button></p>
<p class="hint">{{__('Setting up on this phone?')}} <a href="{{$uri}}">{{__('Open in authenticator app')}}</a></p></details></li>
<li>{{__('Enter the six-digit code the app shows.')}}</li>
</ol>
<form class="row align-end" method="post" action="/portal/account/two-factor/confirm">@csrf
<label>{{__('Code from the app')}}<input name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="7" autofocus></label>
<button class="btn">{{__('Turn on')}}</button></form>
<form method="post" action="/portal/account/two-factor/cancel">@csrf<button class="textlink">{{__('Cancel setup')}}</button></form>
@elseif(!$enabled)
@if($required)<p class="notice">{{__('Administrators must use two-factor sign-in on this site. Set it up to continue.')}}</p>@endif
<form method="post" action="/portal/account/two-factor">@csrf<button class="btn">{{__('Set up two-factor sign-in')}}</button></form>
@else
<p>{{__('On since :date.', ['date' => auth()->user()->two_factor_confirmed_at->translatedFormat('j M Y')])}} {{__($left===1 ? ':count recovery code left.' : ':count recovery codes left.', ['count' => $left])}}</p>
<details class="stack"><summary>{{__('Create new recovery codes')}}</summary>
<form class="row align-end" method="post" action="/portal/account/two-factor/recovery">@csrf
<label>{{__('Your password')}}<input type="password" name="password" required autocomplete="current-password"></label>
<button class="soft">{{__('Create new codes')}}</button></form></details>
@unless($required)
<details class="stack"><summary>{{__('Turn off two-factor sign-in')}}</summary>
<form class="row align-end" method="post" action="/portal/account/two-factor">@csrf @method('delete')
<label>{{__('Your password')}}<input type="password" name="password" required autocomplete="current-password"></label>
<button class="soft danger">{{__('Turn off')}}</button></form></details>
@endunless
@endif
</section>
</div>
@endsection
