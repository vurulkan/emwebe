@extends('layout')
@section('body')
<div class="stack">
<div class="row between"><h1>{{$queue?'Review queue':($admin?'All posts':'My posts')}}</h1><a class="btn" href="/portal/new">+ New post</a></div>
<form class="panel row">@if($admin)@if(!$queue)<input type="hidden" name="all" value="1">@endif @endif
<label>Search by title<input type="search" name="q" value="{{request('q')}}"></label><button class="soft">Search</button></form>
@forelse($posts as $post)
<section class="panel row between"><div><h2><a href="/portal/posts/{{$post->id}}/preview">{{$post->title}}</a></h2>
<p>@if(config('app.turkish') || $post->locale==='tr'){{strtoupper($post->locale)}} / @endif{{\App\Http\Controllers\PostController::TYPES[$post->kind]}} · {{$post->city}} · {{$post->name}} · {{ucfirst($post->state)}}{{ $post->live && $post->live!==$post->latest ? ' · Earlier version still live' : '' }} · {{$post->updated_at}}</p></div>
<div class="row">@if($admin||$post->state!=='pending')<a href="/portal/posts/{{$post->id}}">Edit</a>@endif
<a class="soft" href="/portal/posts/{{$post->id}}/preview">{{$queue?'Review':'Preview'}}</a>
@if(!$queue)
@if($post->state==='draft' && !$post->live)
<form method="post" action="/portal/posts/{{$post->id}}">@csrf @method('DELETE')
<input type="hidden" name="version" value="{{$post->latest}}">
<button class="soft danger" data-confirm="Permanently delete this draft and its revision history?">Delete draft</button></form>
@else
<form method="post" action="/portal/posts/{{$post->id}}/draft">@csrf
<input type="hidden" name="version" value="{{$post->latest}}">
<button class="soft" data-confirm="Move to draft? This removes any live version and cancels review.">Move to draft</button></form>
@endif
@endif
</div></section>
@empty<p class="panel">{{$queue?'You’re all caught up. New submissions will appear here.':'No posts found. Start a new post or try a different title.'}}</p>@endforelse
{{$posts->links('pager')}}</div>
@endsection
