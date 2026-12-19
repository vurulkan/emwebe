@extends('layout', ['title' => 'People'])
@section('body')
<h1>People</h1>
<div class="columns"><div class="stack">@foreach($people as $person)
<section class="panel stack">
<h2>{{$person->name}}</h2><p>{{$person->email}} · {{$person->admin?'Administrator':'Teacher'}} · {{!$person->active?'Disabled':($person->email_verified_at?'Active':'Invited')}}</p>
@if($person->active)
@foreach($members->get($person->id,[]) as $m)
<form class="row" action="/people/{{$person->id}}/{{$m->school_id}}" method="post">@csrf @method('delete')
{{$schools->firstWhere("id",$m->school_id)->city}}<button class="soft" data-confirm="Remove this school membership?">Remove school</button></form>
@endforeach
<form action="/people/{{$person->id}}" method="post">@csrf @method('delete')
<button data-confirm="Disable this account?">Disable account</button></form>
@endif
</section>@endforeach</div>
<form class="panel stack" method="post" action="/people">@csrf
<h2>Send invitation</h2>
<label>Name<input required name="name" value="{{old('name')}}"></label><label>Email<input type="email" required name="email" value="{{old('email')}}"></label>
<label>Role<select name="role"><option value="teacher">Teacher</option><option value="admin">Administrator</option></select></label>
<fieldset><legend>Schools for teachers</legend>
@foreach($schools as $s)<label class="choice"><input type="checkbox" name="schools[]" value="{{$s->id}}">{{$s->city}}</label>@endforeach
</fieldset><button class="btn">Invite</button></form></div>
@endsection