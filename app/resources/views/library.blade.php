@extends('layout',['title'=>'Media library'])
@section('body')
<div class="stack">
<div><h1>Media library</h1>
<p class="hint">Photos, videos and documents for your school’s posts. Open an item to see {{\App\Settings::permissions() ? 'its permission and ' : ''}}where it is used.</p></div>
@include('picker',['editing'=>false])
</div>
@endsection
