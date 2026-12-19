@extends('layout')
@section('body')
<div class="access">
<div><img width="680" height="454" src="/assets/play.webp" alt=""><h2>Every child <em>belongs here.</em></h2></div>
<form class="panel stack" method="post" action="/{{$mode}}">@csrf
<h1>{{['login'=>'Partner sign in','verify'=>'Check your email','reset'=>'Set your password','forgot'=>'Reset password'][$mode]}}</h1>
@if($mode==='verify')
<p>Enter the six-digit code we sent you. It expires in five minutes.</p>
<label>Sign-in code<input name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label>
@else
<label>Email<input type="email" name="email" required value="{{old('email',request('email'))}}" autocomplete="username"></label>
@if($mode!=='forgot')
<label>Password<input type="password" name="password" required autocomplete="{{$mode==='login'?'current-password':'new-password'}}"></label>
@endif
@if($mode==='reset')
<input type="hidden" name="token" value="{{request()->route('token')}}">
<label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
<p>Use at least 12 characters.</p>
@endif
@endif
<button class="btn">{{['login'=>'Sign in','verify'=>'Verify code','reset'=>'Save password','forgot'=>'Email me a link'][$mode]}}</button>
<a href="{{$mode==='login'?'/forgot':'/login'}}">{{$mode==='login'?'Forgot password?':'Back to sign in'}}</a>
</form></div>
@endsection