@extends('layout', ['title' => 'People'])
@section('body')
@php($active=$people->where('active',true))
<div class="stack">
<div class="row between"><div><h1>People</h1>
<p class="hint">{{$active->where('admin',true)->count()}} administrators · {{$active->where('admin',false)->count()}} teachers{{$people->where('active',false)->count() ? ' · '.$people->where('active',false)->count().' disabled' : ''}}</p></div>
<a class="btn" href="#invite">+ Invite someone</a></div>
<div class="columns">
<section class="stack" aria-label="Accounts">
<label class="panel slim">Find a person<input type="search" id="findPerson" placeholder="Name, email or school" autocomplete="off"></label>
<p class="sr" role="status" id="personCount"></p>
<ul class="people-list" id="peopleList">
@foreach($people as $person)
@php($mine=$members->get($person->id,collect())->pluck('school_id'))
@php($status=!$person->active?'Disabled':($person->email_verified_at?'Active':'Invitation pending'))
<li class="panel person @unless($person->active) is-off @endunless" data-search="{{mb_strtolower($person->name.' '.$person->email.' '.$schools->whereIn('id',$mine)->pluck('city')->join(' '))}}">
<div class="person-head">
<span class="initial" aria-hidden="true">{{mb_strtoupper(mb_substr($person->name,0,1))}}</span>
<div class="person-name"><h2>{{$person->name}}@if($person->is(auth()->user())) <small>(you)</small>@endif</h2><p>{{$person->email}}</p></div>
<div class="chips"><span class="chip">{{$person->admin?'Administrator':'Teacher'}}</span>@if($person->two_factor_confirmed_at)<span class="chip ok">2FA</span>@endif<span class="chip {{!$person->active?'bad':($person->email_verified_at?'ok':'warn')}}">{{$status}}</span></div>
</div>
@if($person->active)
<div class="person-schools">
@if($person->admin)
<p class="hint">Administrators can review and edit posts for every school.</p>
@else
<div class="chips" aria-label="Schools">
@forelse($schools->whereIn('id',$mine) as $s)
<form method="post" action="/people/{{$person->id}}/schools/{{$s->id}}">@csrf @method('delete')
<button class="chip removable" aria-label="Remove {{$s->city}} from {{$person->name}}" data-confirm="Remove {{$person->name}} from {{$s->city}}? They will no longer see or edit that school's posts.">{{$s->city}} <span aria-hidden="true">×</span></button></form>
@empty<span class="chip warn">No school yet</span>
@endforelse
</div>
@if($schools->whereNotIn('id',$mine)->count())
<form class="add-school" method="post" action="/people/{{$person->id}}/schools">@csrf
<label class="sr" for="school-{{$person->id}}">Add a school for {{$person->name}}</label>
<select id="school-{{$person->id}}" name="school_id" required><option value="">Add a school…</option>
@foreach($schools->whereNotIn('id',$mine) as $s)<option value="{{$s->id}}">{{$s->city}} · {{$s->name}}</option>@endforeach</select>
<button class="soft">Add</button></form>
@endif
@endif
</div>
@endif
<div class="person-actions">
@if($person->active)
@unless($person->email_verified_at)
<form method="post" action="/people/{{$person->id}}/resend">@csrf<button class="soft">Resend invitation</button></form>
@endunless
@unless($person->is(auth()->user()))
<form method="post" action="/people/{{$person->id}}/role">@csrf<input type="hidden" name="role" value="{{$person->admin?'teacher':'admin'}}">
<button class="soft" data-confirm="{{$person->admin?'Make '.$person->name.' a teacher? They will only see their own schools.':'Make '.$person->name.' an administrator? They will be able to publish posts and manage people.'}}">{{$person->admin?'Make teacher':'Make administrator'}}</button></form>
@if($person->two_factor_confirmed_at)
<form method="post" action="/people/{{$person->id}}/two-factor-reset">@csrf<button class="soft" data-confirm="Reset two-factor sign-in for {{$person->name}}? Use this when they lost their phone. They sign in with their password and can set it up again.">Reset 2FA</button></form>
@endif
<form method="post" action="/people/{{$person->id}}/disable">@csrf<button class="soft" data-confirm="Disable {{$person->name}}? They are signed out and cannot sign in until you enable the account again.">Disable</button></form>
@endunless
@else
<form method="post" action="/people/{{$person->id}}/enable">@csrf<button class="soft">Enable account</button></form>
@endif
@unless($person->is(auth()->user()))
<form method="post" action="/people/{{$person->id}}">@csrf @method('delete')
<button class="soft danger" data-confirm="Permanently delete {{$person->name}}'s account? This cannot be undone. Their posts and files stay and show as “Deleted user”.">Delete account</button></form>
@endunless
</div>
</li>
@endforeach
</ul>
<p class="panel" id="noPerson" hidden>No one matches your search.</p>
</section>
<form class="panel stack sticky-side" id="invite" method="post" action="/people">@csrf
<div><h2>Invite someone</h2><p class="hint">They receive an email link to choose a password. The link is valid for 60 minutes; you can resend it.</p></div>
<label>Name<input required name="name" maxlength="120" value="{{old('name')}}"></label>
<label>Email<input type="email" required name="email" maxlength="254" value="{{old('email')}}"></label>
<fieldset class="segmented"><legend>Role</legend>
<label class="choice"><input type="radio" name="role" value="teacher" @checked(old('role','teacher')==='teacher')>Teacher</label>
<label class="choice"><input type="radio" name="role" value="admin" @checked(old('role')==='admin')>Administrator</label></fieldset>
<fieldset class="stack" id="inviteSchools"><legend>Schools</legend>
<div class="school-picks">@foreach($schools as $s)<label class="choice"><input type="checkbox" name="schools[]" value="{{$s->id}}" @checked(in_array($s->id,old('schools',[])))>{{$s->city}}</label>@endforeach</div>
</fieldset>
<button class="btn">Send invitation</button></form>
</div></div>
@endsection
