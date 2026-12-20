<!doctype html>
@php($locale = app()->getLocale())
<html lang="{{$locale}}" dir="{{\App\Language::dir($locale)}}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? __('Every child belongs') }} · EmWeBe</title>
@isset($canonical)<link rel="canonical" href="{{url($canonical)}}">
@endisset
@if(\App\Language::many())
@foreach($alternates ?? [] as $code => $href)<link rel="alternate" hreflang="{{$code}}" href="{{url($href)}}">
@endforeach
@if(isset($alternates['en']))<link rel="alternate" hreflang="x-default" href="{{url($alternates['en'])}}">@endif
@endif
@foreach(['site','paper','gallery','motion'] as $css)
<link rel="stylesheet" href="{{\App\Asset::url('/assets/'.$css.'.css')}}">
@endforeach
<script>
window.publicSite = {
  language: @js($locale),
  home: @js(\App\Language::prefix($locale) ?: '/'),
  cookie: @js(\App\Language::COOKIE),
  strings: @js((object) ($locale === 'en' ? [] : app('translator')->getLoader()->load($locale, '*', '*'))),
  portal: @js(auth()->check() ? '/portal' : '/login'),
  user: @js(auth()->user()?->active ? auth()->user()->name : null),
  samples: @js($samples ?? false),
  detail: @js(isset($rev) || isset($sections)),
  partners: @js($partners ?? null),
  ages: @js(\App\Http\Controllers\PostController::AGES),
  posts: @js($posts ?? [])
};
</script>
@foreach(['common','examples','gallery','paper'] as $js)
<script defer src="{{\App\Asset::url('/assets/'.$js.'.js')}}"></script>
@endforeach
</head>
<body class="paper" id="home">
<header></header>
@if(\App\Language::many() && isset($alternates))
{{-- paper.js places the menu in the header and a copy of its list in the mobile menu. A post without a translation opens in English inside the chosen language. --}}
@php($versions = collect($alternates))
<template id="languageMenu">@include('language-menu', ['current' => $locale, 'links' => collect(\App\Language::enabled())->mapWithKeys(fn ($code) => [$code => $versions[$code] ?? (isset($fallback) ? \App\Http\Controllers\PostController::url($fallback, $code) : null) ?? $versions['en'] ?? (\App\Language::prefix($code) ?: '/')])->all()])</template>
@endif
<main id="main" tabindex="-1">@yield('body')</main>
@stack('templates')
@if(config('institution.sections') && !isset($sections))
<p class="wrap"><a class="more" href="{{\App\Language::prefix($locale)}}/site-information">{{__('Site information')}}</a></p>
@endif
<footer></footer>
</body></html>
