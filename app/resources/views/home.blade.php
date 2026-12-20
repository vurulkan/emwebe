@extends('public')
@section('body')
<noscript><h1>{{__('Every child belongs here.')}}</h1>
@foreach($posts as $post)<p><a href="{{$post['href']}}">{{$post['title']}}</a></p>@endforeach
<a href="/login">{{__('Partner portal')}}</a></noscript>
@endsection
@push('templates')
<template id="homepage">
      <section class="hero">
        <div class="intro"></div>
        <img src="/assets/play.webp" width="1536" height="1024" alt="" fetchpriority="high" />
      </section>
      <section id="activities" aria-labelledby="activity-title">
        <div class="wrap">
          <div class="tools"></div>
          <div id="results" aria-live="polite"></div>
          <div class="cards"></div>
          <p class="note"></p>
        </div>
      </section>
      <section id="project" class="wrap"></section>
      <section id="resources" aria-labelledby="resources-title"></section>
      <section id="partners" class="wrap"></section>
    </template>
@endpush