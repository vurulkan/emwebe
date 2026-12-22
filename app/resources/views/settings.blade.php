@extends('layout', ['title' => __('Settings')])
@section('body')
<div class="stack">
<h1>{{__('Settings')}}</h1>
<div class="columns">
<form class="panel stack" method="post" action="/portal/settings" autocomplete="off">@csrf
<div><h2>{{__('Email sending')}}</h2>
<p class="hint">{{__('The portal emails invitations, password links, sign-in codes, review decisions and maintenance reminders. Enter the outgoing mail (SMTP) details from your hosting panel or email provider.')}}</p></div>
<div class="field-grid">
<label>{{__('SMTP server')}}<input name="mail_host" required maxlength="255" placeholder="mail.example.org" value="{{old('mail_host',$saved['mail_host']??'')}}"></label>
<label>{{__('Port')}}<input name="mail_port" type="number" required min="1" max="65535" value="{{old('mail_port',$saved['mail_port']??587)}}"></label>
</div>
<label>{{__('Security')}}<select name="mail_security">
<option value="starttls" @selected(old('mail_security',$saved['mail_security']??'starttls')==='starttls')>{{__('STARTTLS · usually port 587')}}</option>
<option value="tls" @selected(old('mail_security',$saved['mail_security']??'')==='tls')>{{__('SSL/TLS · usually port 465')}}</option>
</select></label>
<div class="field-grid">
<label>{{__('Username')}}<input name="mail_username" maxlength="255" autocomplete="off" placeholder="{{__('Usually the full email address')}}" value="{{old('mail_username',$saved['mail_username']??'')}}"></label>
<label>{{__('Password')}}<input name="mail_password" type="password" maxlength="255" autocomplete="new-password" placeholder="{{$hasPassword?__('Saved · leave blank to keep'):''}}"></label>
</div>
@if($hasPassword)<label class="choice"><input type="checkbox" name="forget_password" value="1">{{__('Remove the saved password')}}</label>@endif
<div class="field-grid">
<label>{{__('Sender address')}}<input name="mail_from_address" type="email" required maxlength="254" placeholder="portal@example.org" value="{{old('mail_from_address',$saved['mail_from_address']??'')}}"></label>
<label>{{__('Sender name')}}<input name="mail_from_name" maxlength="100" placeholder="EmWeBe" value="{{old('mail_from_name',$saved['mail_from_name']??'EmWeBe')}}"></label>
</div>
<p class="hint">{{__('Use a sender address on your own domain that the mail server is allowed to send from. The password is stored encrypted.')}}</p>
<div class="row"><button class="btn">{{__('Save mail settings')}}</button>
@if(!empty($saved['mail_host']))<button class="soft danger" name="intent" value="clear" formnovalidate data-confirm="{{__('Remove the saved mail settings and use the hosting configuration file again?')}}">{{__('Remove saved settings')}}</button>@endif</div>
</form>
<aside class="panel stack">
<h2>{{__('Current status')}}</h2>
@if(!empty($saved['mail_host']))
<p><span class="chip ok">{{__('Saved settings in use')}}</span></p>
<p>{{\App\Language::rich('Sending through <strong>:host</strong> as <strong>:from</strong>.', ['host' => $saved['mail_host'], 'from' => $saved['mail_from_address'] ?? ''])}}</p>
@elseif($mailer==='smtp')
<p><span class="chip">{{__('Hosting configuration file')}}</span></p>
<p>{{\App\Language::rich('Sending through <strong>:host</strong> as <strong>:from</strong>.', ['host' => $host, 'from' => $from])}} {{__('Save settings here to replace them.')}}</p>
@else
<p><span class="chip warn">{{__('Emails are not sent')}}</span></p>
<p>{{__('The site writes emails to its log instead of sending them. Save settings here to start sending.')}}</p>
@endif
<form method="post" action="/portal/settings/test">@csrf
<button class="soft">{{__('Send a test email to me')}}</button></form>
<p class="hint">{{__('The test email will be sent to :email.', ['email' => auth()->user()->email])}}</p>
</aside>
</div>
<form class="panel stack" id="security" method="post" action="/portal/settings/security">@csrf
<h2>{{__('Sign-in security')}}</h2>
<fieldset class="stack"><legend>{{__('Email code for administrators')}}</legend>
<p class="hint">{{__('Check that the site can send email before enabling this option. After entering their password, administrators enter a six-digit code sent by email. Those who use an authenticator app skip the email step.')}}</p>
<div class="segmented">
<label class="choice"><input type="radio" name="email_code" value="1" @checked($emailCode)>{{__('On')}}</label>
<label class="choice"><input type="radio" name="email_code" value="0" @checked(!$emailCode)>{{__('Off')}}</label></div></fieldset>
<fieldset class="stack"><legend>{{__('Authenticator app (two-factor)')}}</legend>
<p class="hint">{{__('People add the site to an authenticator app in Account and enter its code after the password.')}} <a href="/portal/account">{{__('Account')}}</a> · {{__('Active administrators using the app: :count of :total', ['count' => $protected, 'total' => $admins])}}</p>
<div class="segmented">
<label class="choice"><input type="radio" name="two_factor" value="off" @checked($twoFactor==='off')>{{__('Off')}}</label>
<label class="choice"><input type="radio" name="two_factor" value="optional" @checked($twoFactor==='optional')>{{__('Optional')}}</label>
<label class="choice"><input type="radio" name="two_factor" value="required" @checked($twoFactor==='required')>{{__('Required for administrators')}}</label></div>
<p class="hint">{{__('If two-factor sign-in is required, administrators must set it up before using the portal. If someone loses their phone, you can reset their two-factor sign-in in People.')}}</p></fieldset>
<div class="row"><button class="btn">{{__('Save sign-in security')}}</button></div>
</form>
<form class="panel stack" id="media" method="post" action="/portal/settings/media">@csrf
<div class="row between"><h2>{{__('Permission to publish')}}</h2><span class="chip {{$permissions?'ok':''}}">{{__($permissions?'On':'Off')}}</span></div>
<p class="hint">{{__('When on, every uploaded photo, video or document needs the reference of the school’s written permission and the date it ends. Files without valid permission are hidden from the website automatically. Turn it off if your schools handle permission outside the portal.')}}</p>
@if($permissions)
<p class="hint">{{__('Turning it off makes all library files publishable without a permission record. Files you removed from the website stay hidden.')}}</p>
<input type="hidden" name="permissions" value="0">
<div class="row"><button class="soft" data-confirm="{{__('Turn off permission checks? Uploads will no longer require a permission record. Files hidden because their permission expired may appear on the website again.')}}">{{__('Turn off')}}</button></div>
@else
@if($unpermitted)<p class="notice">{{__($unpermitted===1?'1 file has no valid permission record. Turning this on hides it and any post using it until you add the permission.':':count files have no valid permission record. Turning this on hides them and any post using them until you add the permission.', ['count' => $unpermitted])}}</p>@endif
<input type="hidden" name="permissions" value="1">
<div class="row"><button class="btn" @if($unpermitted) data-confirm="{{__('Turn on permission checks? Files without valid permission (:count) and posts using them will be hidden.', ['count' => $unpermitted])}}" @endif>{{__('Turn on')}}</button></div>
@endif
</form>
</div>
@endsection
