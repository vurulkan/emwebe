@extends('layout',['title'=>__('Media library')])
@section('body')
<div class="stack">
<div><h1>{{__('Media library')}}</h1>
<p class="hint">{{__(\App\Settings::permissions() ? 'Photos, videos and documents for your school’s posts. Open an item to see its permission and where it is used.' : 'Photos, videos and documents for your school’s posts. Open an item to see where it is used.')}}</p></div>
@include('picker',['editing'=>false])
</div>
@endsection
