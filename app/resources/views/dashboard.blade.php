@extends('layout', ['title' => $queue ? 'Review queue' : ($admin ? 'All posts' : 'My posts')])
@section('body')
<div class="stack">
<div class="row between"><h1>{{$queue?'Review queue':($admin?'All posts':'My posts')}}</h1><a class="btn" href="/portal/new">+ New post</a></div>
<form class="panel post-filters" role="search" aria-label="Filter posts">@if($admin && !$queue)<input type="hidden" name="all" value="1">@endif
<label class="grow">Search by title<input type="search" name="q" maxlength="150" value="{{request('q')}}" placeholder="Title"></label>
<label>Type<select name="kind"><option value="">All types</option>@foreach(\App\Http\Controllers\PostController::TYPES as $key=>$label)<option value="{{$key}}" @selected(request('kind')===$key)>{{$label}}</option>@endforeach</select></label>
@unless($queue)<label>Status<select name="state"><option value="">All statuses</option>@foreach(\App\Http\Controllers\PostController::STATES as $key=>$label)<option value="{{$key}}" @selected(request('state')===$key)>{{$label}}</option>@endforeach</select></label>@endunless
@if($schools->count()>1)<label>School<select name="school"><option value="">All schools</option>@foreach($schools as $s)<option value="{{$s->id}}" @selected((int)request('school')===$s->id)>{{$s->city}}</option>@endforeach</select></label>@endif
@if(config('app.turkish'))<label>Language<select name="locale"><option value="">All languages</option><option value="en" @selected(request('locale')==='en')>English</option><option value="tr" @selected(request('locale')==='tr')>Turkish</option></select></label>@endif
<div class="filter-actions"><button class="btn">Search</button>@if($filtered)<a class="soft" href="/portal{{$admin && !$queue ? '?all=1' : ''}}">Clear</a>@endif</div>
</form>
<p class="hint" role="status">{{$posts->total()}} {{$posts->total()===1?'post':'posts'}}{{$filtered?' match your filters':''}}</p>
@if($admin && !$queue)
<details class="panel" @if($errors->hasAny(['month','external','duplicates'])) open @endif>
<summary>Reports and maintenance</summary>
<p><a class="soft" href="/portal/maintenance">Maintenance register</a></p>
<form class="stack" action="/portal/reports/usage">
<p>Guest requests include repeat visits. Other platforms use the latest totals recorded in the <a href="/portal/maintenance#platforms">maintenance register</a> up to the selected month.</p>
<div class="row">
<label>Month<input type="month" required name="month" value="{{old('month',today()->format('Y-m'))}}"></label>
</div>
<div class="row"><button class="btn">Download usage CSV</button>
<a class="soft" href="/portal/reports/inventory">Download inventory CSV</a></div>
<p>Inventory lists posts, permissions and local files. Check external links separately.</p>
</form></details>
@endif
@forelse($posts as $post)
<section class="panel row between"><div><h2><a href="/portal/posts/{{$post->id}}/preview">{{$post->title}}</a></h2>
<p>@if(config('app.turkish') || $post->locale==='tr'){{strtoupper($post->locale)}} / @endif{{\App\Http\Controllers\PostController::TYPES[$post->kind]}} · {{$post->city}} · {{$post->name}} · {{\App\Http\Controllers\PostController::STATES[$post->state] ?? ucfirst($post->state)}}{{ $post->live && $post->live!==$post->latest ? ' · Earlier version still live' : '' }} · {{$post->updated_at}}</p></div>
<div class="row">@if($admin||$post->state!=='pending')<a href="/portal/posts/{{$post->id}}">Edit</a>@endif
<a class="soft" href="/portal/posts/{{$post->id}}/preview">{{$queue?'Review':'Preview'}}</a>
@if($post->live)<a class="soft" href="{{\App\Http\Controllers\PostController::url($post)}}" target="_blank" rel="noopener">View live ↗</a>@endif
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
@empty<p class="panel">{{$filtered?'No posts match these filters. Change or clear them.':($queue?'You’re all caught up. New submissions will appear here.':'No posts yet. Start a new post.')}}</p>@endforelse
{{$posts->links('pager')}}</div>
@endsection
