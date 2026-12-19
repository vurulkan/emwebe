@extends('public', ['title' => 'Site information'])
@section('body')
<div class="wrap detail">
    <div class="trail">
        <a href="/" class="more">← Home</a>
        <button id="print" class="textbtn">Print</button>
    </div>
    <h1>Site information</h1>
    <div class="reading">
        @foreach($sections as $heading => $text)
        <h2>{{ $heading }}</h2>
        <p style="white-space: pre-line; overflow-wrap: anywhere">{{ $text }}</p>
        @endforeach
    </div>
</div>
@endsection
