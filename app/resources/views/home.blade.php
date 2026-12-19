@extends('layout')
@section('body')
<div class="access hero"><div><h1>Every child <em>belongs here.</em></h1>
<p>Six schools in five countries support children with special educational needs through art, sport, relaxation and outdoor learning.</p></div>
<img width="680" height="454" src="/assets/play.webp" alt=""></div>
<div class="stack"><h2>From our schools</h2>
<div class="row"><a href="/">All</a>@foreach(\App\Http\Controllers\PostController::TYPES as $key=>$label)<a class="soft" href="/?kind={{$key}}">{{$label}}</a>@endforeach</div>
<div class="tiles">@forelse($posts as $item) @include('tile') @empty<p>Published posts will appear here.</p>@endforelse</div>
{{$posts->links('pager')}}</div>
@endsection