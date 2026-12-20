@extends('layout', ['title' => __($queue ? 'Review queue' : ($admin ? 'All posts' : 'My posts'))])
@section('body')
<div class="stack">
<div class="row between"><h1>{{__($queue?'Review queue':($admin?'All posts':'My posts'))}}</h1><a class="btn" href="/portal/new">+ {{__('New post')}}</a></div>
<form class="panel post-filters" role="search" aria-label="{{__('Filter posts')}}">@if($admin && !$queue)<input type="hidden" name="all" value="1">@endif
<label class="grow">{{__('Search by title')}}<input type="search" name="q" maxlength="150" value="{{request('q')}}" placeholder="{{__('Title')}}"></label>
<label>{{__('Type')}}<select name="kind"><option value="">{{__('All types')}}</option>@foreach(\App\Http\Controllers\PostController::TYPES as $key=>$label)<option value="{{$key}}" @selected(request('kind')===$key)>{{__($label)}}</option>@endforeach</select></label>
@unless($queue)<label>{{__('Status')}}<select name="state"><option value="">{{__('All statuses')}}</option>@foreach(\App\Http\Controllers\PostController::STATES as $key=>$label)<option value="{{$key}}" @selected(request('state')===$key)>{{__($label)}}</option>@endforeach</select></label>@endunless
@if($schools->count()>1)<label>{{__('School')}}<select name="school"><option value="">{{__('All schools')}}</option>@foreach($schools as $s)<option value="{{$s->id}}" @selected((int)request('school')===$s->id)>{{$s->city}}</option>@endforeach</select></label>@endif
@if(\App\Language::many())<label>{{__('Language')}}<select name="locale"><option value="">{{__('All languages')}}</option>@foreach(\App\Language::enabled() as $code)<option value="{{$code}}" @selected(request('locale')===$code)>{{\App\Language::name($code)}}</option>@endforeach</select></label>@endif
<div class="filter-actions"><button class="btn">{{__('Search')}}</button>@if($filtered)<a class="soft" href="/portal{{$admin && !$queue ? '?all=1' : ''}}">{{__('Clear')}}</a>@endif</div>
</form>
<p class="hint" role="status">{{__($filtered ? ($posts->total()===1 ? ':count post matches your filters' : ':count posts match your filters') : ($posts->total()===1 ? ':count post' : ':count posts'), ['count' => $posts->total()])}}</p>
@forelse($posts as $post)
<section class="panel row between"><div><h2><a href="/portal/posts/{{$post->id}}/preview">{{$post->title}}</a></h2>
<p>@if(\App\Language::many() || $post->locale!=='en'){{strtoupper($post->locale)}} / @endif{{__(\App\Http\Controllers\PostController::TYPES[$post->kind])}} · {{$post->city}} · {{$post->name}} · {{__(\App\Http\Controllers\PostController::STATES[$post->state] ?? ucfirst($post->state))}}{{ $post->live && $post->live!==$post->latest ? ' · '.__('Earlier version still live') : '' }} · {{$post->updated_at}}</p></div>
<div class="row">@if($admin||$post->state!=='pending')<a href="/portal/posts/{{$post->id}}">{{__('Edit')}}</a>@endif
<a class="soft" href="/portal/posts/{{$post->id}}/preview">{{__($queue?'Review':'Preview')}}</a>
@if($post->live)<a class="soft" href="{{\App\Http\Controllers\PostController::url($post)}}" target="_blank" rel="noopener">{{__('View live')}} ↗</a>@endif
@if(!$queue)
@if($post->state==='draft' && !$post->live)
<form method="post" action="/portal/posts/{{$post->id}}">@csrf @method('DELETE')
<input type="hidden" name="version" value="{{$post->latest}}">
<button class="soft danger" data-confirm="{{__('Permanently delete this draft and its revision history?')}}">{{__('Delete draft')}}</button></form>
@else
<form method="post" action="/portal/posts/{{$post->id}}/draft">@csrf
<input type="hidden" name="version" value="{{$post->latest}}">
<button class="soft" data-confirm="{{__('Move to draft? This removes any live version and cancels review.')}}">{{__('Move to draft')}}</button></form>
@endif
@endif
</div></section>
@empty<p class="panel">{{__($filtered?'No posts match these filters. Change or clear them.':($queue?'You’re all caught up. New submissions will appear here.':'No posts yet. Start a new post.'))}}</p>@endforelse
{{$posts->links('pager')}}</div>
@endsection
