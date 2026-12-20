@extends('layout', ['title' => __('To translate')])
@section('body')
<div class="stack">
<h1>{{__('To translate')}}</h1>
<form class="panel post-filters" role="search" aria-label="{{__('Filter posts')}}">
<label>{{__('Language')}}<select name="lang"><option value="">{{__('All languages')}}</option>@foreach(\App\Language::translations() as $code)<option value="{{$code}}" lang="{{$code}}" @selected($language===$code)>{{\App\Language::name($code)}}</option>@endforeach</select></label>
<div class="filter-actions"><button class="btn">{{__('Search')}}</button>@if($language)<a class="soft" href="/portal/to-translate">{{__('Clear')}}</a>@endif</div>
</form>
<p class="hint" role="status">{{__(count($rows)===1 ? ':count post' : ':count posts', ['count' => count($rows)])}}</p>
@forelse($rows as $row)
<section class="panel stack translate-row"><div><h2><a href="/portal/posts/{{$row['post']->id}}/preview" lang="en">{{$row['post']->title}}</a></h2>
<p class="hint">{{__(\App\Http\Controllers\PostController::TYPES[$row['post']->kind])}} · {{$row['post']->city}}</p></div>
@foreach(['missing' => __('Missing'), 'stale' => __('Needs update'), 'mediaMissing' => __('Missing media translations')] as $key => $label)@if($row[$key])
<p class="row"><span>{{$label}}:</span>@foreach($row[$key] as $code => $href)<a class="chip-link" href="{{$href}}" hreflang="{{$code}}" title="{{\App\Language::name($code)}}"><span class="sr">{{\App\Language::name($code)}}</span><span aria-hidden="true">{{strtoupper($code)}}</span></a>@endforeach</p>
@endif @endforeach
</section>
@empty<p class="panel">{{__('Nothing to translate. Every published post is up to date in these languages.')}}</p>@endforelse
</div>
@endsection
