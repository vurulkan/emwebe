<!doctype html>
<html lang="{{app()->getLocale()}}" dir="{{\App\Language::dir(app()->getLocale())}}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? __('Partner portal') }} · EmWeBe</title>
@if(app()->getLocale() !== 'en')<script>window.strings=@js((object) app('translator')->getLoader()->load(app()->getLocale(), '*', '*'));</script>@endif
@foreach(['site','paper','portal','motion'] as $css)
<link rel="stylesheet" href="{{\App\Asset::url('/assets/'.$css.'.css')}}">
@endforeach
<link rel="stylesheet" href="{{\App\Asset::url('/portal.css')}}">
@if(request()->is('portal/posts/*/preview'))
<link rel="stylesheet" href="{{\App\Asset::url('/assets/gallery.css')}}">
<script src="{{\App\Asset::url('/assets/common.js')}}" defer></script><script src="{{\App\Asset::url('/assets/gallery.js')}}" defer></script>
@endif
<script src="{{\App\Asset::url('/portal.js')}}" defer></script></head>
<body class="paper in-portal">
<main id="main" tabindex="-1">
@guest
@yield('body')
@else
@php($user=auth()->user())
@php($queuePage=request()->is('portal')&&!request()->boolean('all')&&$user->admin)
<a class="skip" href="#screen">{{__('Skip to content')}}</a>
<div class="workspace">
<aside class="rail"><div class="rail-brand">@include('brand')</div>
<div class="rail-menu" role="navigation" aria-label="{{__('Portal')}}">
@php($toTranslate = \App\Language::many() ? '<a href="/portal/to-translate" '.(request()->is('portal/to-translate') ? 'aria-current="page"' : '').'>'.e(__('To translate')).'</a>' : '')
@if($user->isSiteTranslator())
<a href="/portal/translations" @if(request()->is('portal/translations'))aria-current="page"@endif>{{__('Translations')}}</a>
@elseif($user->isTranslator())
{!! $toTranslate !!}
@else
@if($user->admin)
<a href="/portal" @if($queuePage)aria-current="page"@endif>{{__('Review queue')}}</a>
@endif
<a href="/portal{{$user->admin?'?all=1':''}}" @if(!$queuePage && request()->is('portal'))aria-current="page"@endif>{{__($user->admin?'All posts':'My posts')}}</a>
<a href="/portal/new" @if(request()->is('portal/new'))aria-current="page"@endif>{{__('New post')}}</a>
{!! $toTranslate !!}
<a href="/portal/library" @if(request()->is('portal/library'))aria-current="page"@endif>{{__('Media library')}}</a>
@if($user->admin)<a href="/people" @if(request()->is('people'))aria-current="page"@endif>{{__('People')}}</a>
<a href="/portal/maintenance" @if(request()->is('portal/maintenance'))aria-current="page"@endif>{{__('Maintenance')}}</a>
<a href="/portal/settings" @if(request()->is('portal/settings'))aria-current="page"@endif>{{__('Settings')}}</a>
@if(\App\Language::many())<a href="/portal/translations" @if(request()->is('portal/translations'))aria-current="page"@endif>{{__('Translations')}}</a>@endif
@endif
@endif
<a href="/portal/account" @if(request()->is('portal/account'))aria-current="page"@endif>{{__('Account')}}</a>
@unless($user->isSiteTranslator() || $user->isTranslator())<a href="/portal/guide" @if(request()->is('portal/guide'))aria-current="page"@endif>{{__('Quick guide')}}</a>@endunless
<a class="siteLink" href="/" target="_blank" rel="noopener">{{__('View website')}} ↗</a>
</div>
<div class="rail-foot"><img src="/assets/play.webp" alt=""><p>{{__('Every child belongs here.')}}</p></div>
</aside>
<div class="desk">
<div class="deskbar">
<div class="miniBrand">@include('brand', ['brandHref' => '/portal'])</div>
<strong>{{__($user->admin?'Admin panel':'Partner portal')}}</strong>
@if(\App\Language::many())@include('language-menu')@endif
<div class="identity"><span class="initial">{{mb_substr($user->name,0,1)}}</span><div>{{$user->name}}<small>{{__($user->roleName())}}</small></div></div>
<form method="post" action="/logout">@csrf<button id="logout" aria-label="{{__('Sign out')}}"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M10 4H4v16h6M10 12h11m-5-5 5 5-5 5"/></svg><span>{{__('Sign out')}}</span></button></form>
</div>
<div class="workarea">@include('alerts')<div id="screen" tabindex="-1">@yield('body')</div></div>
</div></div>
@endguest
</main></body></html>
