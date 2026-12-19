@extends('layout',['title'=>'Media library'])
@section('body')
<h1>Media library</h1>
<label>School<select id="librarySchool">@foreach($schools as $school)<option value="{{$school->id}}">{{$school->city}} · {{$school->name}}</option>@endforeach</select></label>
@include('picker',['editing'=>false])
@endsection