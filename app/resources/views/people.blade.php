@extends('layout', ['title' => __('People')])
@section('body')
@php($active=$people->where('active',true))
<div class="stack">
<div class="row between"><div><h1>{{__('People')}}</h1>
<p class="hint">{{__('Administrators: :count', ['count' => $active->where('admin',true)->count()])}} · {{__('Teachers: :count', ['count' => $active->filter(fn ($p) => $p->roleName() === 'Teacher')->count()])}}@if($active->contains(fn ($p) => $p->isTranslator())) · {{__('Translators: :count', ['count' => $active->filter(fn ($p) => $p->isTranslator())->count()])}}@endif @if($active->contains(fn ($p) => $p->isSiteTranslator())) · {{__('Site translators: :count', ['count' => $active->filter(fn ($p) => $p->isSiteTranslator())->count()])}}@endif{{$people->where('active',false)->count() ? ' · '.__('Disabled: :count', ['count' => $people->where('active',false)->count()]) : ''}}</p></div>
<a class="btn" href="#invite">+ {{__('Invite someone')}}</a></div>
<div class="columns">
<section class="stack" aria-label="{{__('Accounts')}}">
<label class="panel slim">{{__('Find a person')}}<input type="search" id="findPerson" placeholder="{{__('Name, email or school')}}" autocomplete="off"></label>
<p class="sr" role="status" id="personCount"></p>
<ul class="people-list" id="peopleList">
@foreach($people as $person)
@php($mine=$members->get($person->id,collect())->pluck('school_id'))
@php($status=__(!$person->active?'Disabled':($person->email_verified_at?'Active':'Invitation pending')))
<li class="panel person @unless($person->active) is-off @endunless" data-search="{{mb_strtolower($person->name.' '.$person->email.' '.$schools->whereIn('id',$mine)->pluck('city')->join(' '))}}">
<div class="person-head">
<span class="initial" aria-hidden="true">{{mb_strtoupper(mb_substr($person->name,0,1))}}</span>
<div class="person-name"><h2>{{$person->name}}@if($person->is(auth()->user())) <small>({{__('you')}})</small>@endif</h2><p>{{$person->email}}</p></div>
<div class="chips"><span class="chip">{{__($person->roleName())}}</span>@if(\App\Language::many() && $person->preferredLocale())<span class="chip" title="{{\App\Language::name($person->locale)}}">{{strtoupper($person->locale)}}</span>@endif @if($person->two_factor_confirmed_at)<span class="chip ok">2FA</span>@endif<span class="chip {{!$person->active?'bad':($person->email_verified_at?'ok':'warn')}}">{{$status}}</span></div>
</div>
@if($person->active)
<div class="person-schools">
@if($person->admin)
<p class="hint">{{__('Administrators can review and edit posts for every school.')}}</p>
@elseif($person->isSiteTranslator())
<form class="stack" method="post" action="/people/{{$person->id}}/languages">@csrf
<fieldset><legend class="hint">{{__('Site translators can edit menus, buttons, messages and emails in the selected languages. An administrator must approve their changes.')}}</legend>
<div class="school-picks">@foreach(\App\Language::translations() as $code)<label class="choice"><input type="checkbox" name="languages[]" value="{{$code}}" @checked(in_array($code, $person->siteLanguages(), true))><span lang="{{$code}}">{{\App\Language::name($code)}}</span></label>@endforeach</div></fieldset>
<div><button class="soft">{{__('Save languages')}}</button></div></form>
@else
<div class="chips" aria-label="{{__('Schools')}}">
@forelse($schools->whereIn('id',$mine) as $s)
<form method="post" action="/people/{{$person->id}}/schools/{{$s->id}}">@csrf @method('delete')
<button class="chip removable" aria-label="{{__('Remove :city from :name', ['city' => $s->city, 'name' => $person->name])}}" data-confirm="{{__('Remove :name from :city? They will no longer see or edit that school’s posts.', ['city' => $s->city, 'name' => $person->name])}}">{{$s->city}} <span aria-hidden="true">×</span></button></form>
@empty<span class="chip warn">{{__('No school yet')}}</span>
@endforelse
</div>
@if($schools->whereNotIn('id',$mine)->count())
<form class="add-school" method="post" action="/people/{{$person->id}}/schools">@csrf
<label class="sr" for="school-{{$person->id}}">{{__('Add a school for :name', ['name' => $person->name])}}</label>
<select id="school-{{$person->id}}" name="school_id" required><option value="">{{__('Add a school…')}}</option>
@foreach($schools->whereNotIn('id',$mine) as $s)<option value="{{$s->id}}">{{$s->city}} · {{$s->name}}</option>@endforeach</select>
<button class="soft">{{__('Add')}}</button></form>
@endif
@endif
</div>
@endif
<div class="person-actions">
@if($person->active)
@unless($person->email_verified_at)
<form method="post" action="/people/{{$person->id}}/resend">@csrf<button class="soft">{{__('Resend invitation')}}</button></form>
@endunless
@unless($person->is(auth()->user()))
@unless($person->isSiteTranslator() || $person->isTranslator())
<form method="post" action="/people/{{$person->id}}/role">@csrf<input type="hidden" name="role" value="{{$person->admin?'teacher':'admin'}}">
<button class="soft" data-confirm="{{__($person->admin?'Make :name a teacher? They will only see their own schools.':'Make :name an administrator? They will be able to publish posts and manage people.', ['name' => $person->name])}}">{{__($person->admin?'Make teacher':'Make administrator')}}</button></form>
@endunless
@if($person->two_factor_confirmed_at)
<form method="post" action="/people/{{$person->id}}/two-factor-reset">@csrf<button class="soft" data-confirm="{{__('Reset two-factor sign-in for :name? If they have lost their phone, they can sign in with their password and set up two-factor sign-in again.', ['name' => $person->name])}}">{{__('Reset 2FA')}}</button></form>
@endif
<form method="post" action="/people/{{$person->id}}/disable">@csrf<button class="soft" data-confirm="{{__('Disable :name? They are signed out and cannot sign in until you enable the account again.', ['name' => $person->name])}}">{{__('Disable')}}</button></form>
@endunless
@else
<form method="post" action="/people/{{$person->id}}/enable">@csrf<button class="soft">{{__('Enable account')}}</button></form>
@endif
@unless($person->is(auth()->user()))
<form method="post" action="/people/{{$person->id}}">@csrf @method('delete')
<button class="soft danger" data-confirm="{{__('Permanently delete :name’s account? This cannot be undone. Their posts and files will remain, but their name will be removed.', ['name' => $person->name])}}">{{__('Delete account')}}</button></form>
@endunless
</div>
</li>
@endforeach
</ul>
<p class="panel" id="noPerson" hidden>{{__('No one matches your search.')}}</p>
</section>
<form class="panel stack sticky-side" id="invite" method="post" action="/people">@csrf
<div><h2>{{__('Invite someone')}}</h2><p class="hint">{{__('We’ll email an invitation link to set a password. It works for 60 minutes. You can resend the invitation.')}}</p></div>
<label>{{__('Name')}}<input required name="name" maxlength="120" value="{{old('name')}}"></label>
<label>{{__('Email')}}<input type="email" required name="email" maxlength="254" value="{{old('email')}}"></label>
<fieldset class="segmented"><legend>{{__('Role')}}</legend>
<label class="choice"><input type="radio" name="role" value="teacher" @checked(old('role','teacher')==='teacher')>{{__('Teacher')}}</label>
<label class="choice"><input type="radio" name="role" value="admin" @checked(old('role')==='admin')>{{__('Administrator')}}</label>
@if(\App\Language::many())<label class="choice"><input type="radio" name="role" value="post_translator" @checked(old('role')==='post_translator')>{{__('Translator')}}</label>
<label class="choice"><input type="radio" name="role" value="translator" @checked(old('role')==='translator')>{{__('Site translator')}}</label>@endif</fieldset>
<fieldset class="stack" id="inviteSchools"><legend>{{__('Schools')}}</legend>
<div class="school-picks">@foreach($schools as $s)<label class="choice"><input type="checkbox" name="schools[]" value="{{$s->id}}" data-language="{{\App\Language::forCountry($s->code)}}" @checked(in_array($s->id,old('schools',[])))>{{$s->city}}</label>@endforeach</div>
</fieldset>
@if(\App\Language::many())
<fieldset class="stack" id="inviteLanguages" hidden><legend>{{__('Languages to translate')}}</legend>
<p class="hint">{{__('Site translators edit only menus, buttons, messages and emails. An administrator must approve their changes.')}}</p>
<div class="school-picks">@foreach(\App\Language::translations() as $code)<label class="choice"><input type="checkbox" name="languages[]" value="{{$code}}" @checked(in_array($code, old('languages', []), true))><span lang="{{$code}}">{{\App\Language::name($code)}}</span></label>@endforeach</div>
</fieldset>
<label>{{__('Invitation and portal language')}}<select name="locale" id="inviteLanguage">@foreach(\App\Language::enabled() as $code)<option value="{{$code}}" lang="{{$code}}" @selected(old('locale', 'en')===$code)>{{\App\Language::name($code)}}</option>@endforeach</select></label>
<p class="hint">{{__('The language defaults to that of the first school you select. You can choose another language here. The recipient can change it later in Account.')}}</p>
@endif
<button class="btn">{{__('Send invitation')}}</button></form>
</div></div>
@endsection
