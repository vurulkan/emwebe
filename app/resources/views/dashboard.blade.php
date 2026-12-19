@extends('layout')
@section('body')
<div id="screen" class="stack">
<p>{{auth()->user()->name}} · {{$admin?'Administrator':'Teacher'}}</p>
<div class="row between"><h1>{{$queue?'Review queue':($admin?'All posts':'My posts')}}</h1><a class="btn" href="/portal/new">+ New post</a></div>
<form class="row">@if($admin)<a href="{{$queue?'/portal?all=1':'/portal'}}">{{$queue?'All posts':'Review queue'}}</a>@if(!$queue)<input type="hidden" name="all" value="1">@endif @endif
<label>Search by title<input type="search" name="q" value="{{request('q')}}"></label><button class="soft">Search</button></form>
@forelse($posts as $post)
<section class="panel row between"><div><h2><a href="/portal/posts/{{$post->id}}/preview">{{$post->title}}</a></h2>
<p>{{$post->city}} · {{$post->name}} · {{ucfirst($post->state)}} · {{$post->updated_at}}</p></div>
<div class="row">@if($admin||$post->state!=='pending')<a href="/portal/posts/{{$post->id}}">Edit</a>@endif
<a class="soft" href="/portal/posts/{{$post->id}}/preview">{{$queue?'Review':'Preview'}}</a></div></section>
@empty<p class="panel">No posts here yet.</p>@endforelse
{{$posts->links('pager')}}</div>
@endsection