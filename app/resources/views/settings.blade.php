@extends('layout', ['title' => 'Settings'])
@section('body')
<div class="stack">
<h1>Settings</h1>
<div class="columns">
<form class="panel stack" method="post" action="/portal/settings" autocomplete="off">@csrf
<div><h2>Email sending</h2>
<p class="hint">The portal emails invitations, password links, sign-in codes, review decisions and maintenance reminders. Enter the outgoing mail (SMTP) details from your hosting panel or email provider.</p></div>
<div class="field-grid">
<label>SMTP server<input name="mail_host" required maxlength="255" placeholder="mail.example.org" value="{{old('mail_host',$saved['mail_host']??'')}}"></label>
<label>Port<input name="mail_port" type="number" required min="1" max="65535" value="{{old('mail_port',$saved['mail_port']??587)}}"></label>
</div>
<label>Security<select name="mail_security">
<option value="starttls" @selected(old('mail_security',$saved['mail_security']??'starttls')==='starttls')>STARTTLS · usually port 587</option>
<option value="tls" @selected(old('mail_security',$saved['mail_security']??'')==='tls')>SSL/TLS · usually port 465</option>
</select></label>
<div class="field-grid">
<label>Username<input name="mail_username" maxlength="255" autocomplete="off" placeholder="Usually the full email address" value="{{old('mail_username',$saved['mail_username']??'')}}"></label>
<label>Password<input name="mail_password" type="password" maxlength="255" autocomplete="new-password" placeholder="{{$hasPassword?'Saved · leave blank to keep':''}}"></label>
</div>
@if($hasPassword)<label class="choice"><input type="checkbox" name="forget_password" value="1">Remove the saved password</label>@endif
<div class="field-grid">
<label>Sender address<input name="mail_from_address" type="email" required maxlength="254" placeholder="portal@example.org" value="{{old('mail_from_address',$saved['mail_from_address']??'')}}"></label>
<label>Sender name<input name="mail_from_name" maxlength="100" placeholder="EmWeBe" value="{{old('mail_from_name',$saved['mail_from_name']??'EmWeBe')}}"></label>
</div>
<p class="hint">Use a sender address on your own domain that the mail server is allowed to send from. The password is stored encrypted.</p>
<div class="row"><button class="btn">Save mail settings</button>
@if(!empty($saved['mail_host']))<button class="soft danger" name="intent" value="clear" formnovalidate data-confirm="Remove the saved mail settings and use the hosting configuration file again?">Remove saved settings</button>@endif</div>
</form>
<aside class="panel stack">
<h2>Current status</h2>
@if(!empty($saved['mail_host']))
<p><span class="chip ok">Saved settings in use</span></p>
<p>Sending through <strong>{{$saved['mail_host']}}</strong> as <strong>{{$saved['mail_from_address']??''}}</strong>.</p>
@elseif($mailer==='smtp')
<p><span class="chip">Hosting configuration file</span></p>
<p>Sending through <strong>{{$host}}</strong> as <strong>{{$from}}</strong>. Save settings here to replace them.</p>
@else
<p><span class="chip warn">Emails are not sent</span></p>
<p>The site writes emails to its log instead of sending them. Save settings here to start sending.</p>
@endif
<form method="post" action="/portal/settings/test">@csrf
<button class="soft">Send a test email to me</button></form>
<p class="hint">The test goes to {{auth()->user()->email}}.</p>
</aside>
</div></div>
@endsection
