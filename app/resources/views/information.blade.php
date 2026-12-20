@extends('public', ['title' => __('Site information')])
@section('body')
<div class="wrap detail">
    <div class="trail">
        <a href="{{\App\Language::prefix(app()->getLocale()) ?: '/'}}" class="more">← {{__('Home')}}</a>
        <button id="print" class="textbtn">{{__('Print')}}</button>
    </div>
    <h1>{{__('Site information')}}</h1>
    {{-- Institution text is configured in English. --}}
    <div class="reading" lang="en">
        @foreach($sections as $heading => $text)
        <h2>{{ $heading }}</h2>
        <p style="white-space: pre-line; overflow-wrap: anywhere">{{ $text }}</p>
        @endforeach
    </div>
</div>
@endsection
