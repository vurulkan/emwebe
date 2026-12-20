@php($app=$mode==='verify' && (session('challenge')['type'] ?? null)==='app')
@extends('layout', ['title' => __(['login'=>'Sign in','verify'=>$app?'Two-factor sign-in':'Check your email','reset'=>'Set your password','forgot'=>'Reset password'][$mode])])
@section('body')
<div class="access">
<div class="welcome">@include('brand')
<div class="welcome-content"><img class="access-art" width="1536" height="1024" src="/assets/play.webp" alt=""><p>{{__('Every child')}} <em>{{__('belongs here.')}}<svg class="line" viewBox="0 0 350 28" aria-hidden="true" preserveAspectRatio="none"><path fill="#ffcb38" d="M1 18Q130-10 333 8L343 11Q226 4 83 17Q215 4 349 17L343 22Q207 11 28 27L17 24L39 19L4 23Z"/></svg><svg class="heart" viewBox="0 0 65 62" aria-hidden="true"><path d="M22 53C-15 10 12-9 25 21 42-10 75 4 43 35L22 53C10 39 5 26 6 20M24 50Q66 21 53 10" fill="none" stroke="#ff6862" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg></em></p></div></div>
<div class="gateway"><a href="/" class="back-link">← {{__('Back to website')}}</a>
<form id="signin" method="post" action="/{{$mode}}">@csrf
<h1>{{__(['login'=>'Partner portal','verify'=>$app?'Enter your code':'Check your email','reset'=>'Set your password','forgot'=>'Reset password'][$mode])}}</h1>
@if($mode==='login')<p>{{__('Sign in to manage your school’s posts.')}}</p>@endif
@include('alerts')
@if($mode==='verify')
@if($app)
<p>{{__('Open your authenticator app and enter the six-digit code for EmWeBe. Lost your phone? Enter one of your recovery codes instead.')}}</p>
<label class="field">{{__('Code')}}<input name="code" required autocomplete="one-time-code" maxlength="11" autofocus></label>
@else
<p>{{__('Enter the six-digit code we sent you. It expires in five minutes.')}}</p>
<label class="field">{{__('Sign-in code')}}<input name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label>
@endif
@else
<label class="field">{{__('Email')}}<input type="email" name="email" required value="{{old('email',request('email'))}}" autocomplete="username"></label>
@if($mode!=='forgot')
<label class="field">{{__('Password')}}<input type="password" name="password" required autocomplete="{{$mode==='login'?'current-password':'new-password'}}"></label>
@endif
@if($mode==='reset')
<input type="hidden" name="token" value="{{request()->route('token')}}">
<label class="field">{{__('Confirm password')}}<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
<p>{{__('Use at least 12 characters.')}}</p>
@endif
@endif
<button class="btn">{{__(['login'=>'Sign in','verify'=>'Verify code','reset'=>'Save password','forgot'=>'Email me a link'][$mode])}}</button>
<a class="back-link" href="{{$mode==='login'?'/forgot':'/login'}}">{{__($mode==='login'?'Forgot password?':'Back to sign in')}}</a>
</form>
@if(\App\Language::many())
<div id="languagePick" role="navigation" aria-label="{{__('Language')}}">@foreach(\App\Language::enabled() as $code)<a lang="{{$code}}" hreflang="{{$code}}" href="{{request()->fullUrlWithQuery(['lang' => $code])}}" @if($code === app()->getLocale()) aria-current="true" @endif>{{\App\Language::name($code)}}</a>@endforeach</div>
@endif
</div></div>
@endsection
