<!doctype html>
@php($locale = app()->getLocale())
<html lang="{{$locale}}" dir="{{\App\Language::dir($locale)}}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? __('Every child belongs') }} · EmWeBe</title>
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
{{-- shortcut: plain selector under the header; M7.8 moves it into the header and mobile menu. --}}
<div class="wrap row" id="languagePick" role="navigation" aria-label="{{__('Language')}}">
@foreach(\App\Language::enabled() as $code)<a class="{{$code === $locale ? 'btn' : 'more'}}" lang="{{$code}}" hreflang="{{$code}}" data-language="{{$code}}" href="{{$alternates[$code] ?? (\App\Language::prefix($code) ?: '/')}}" @if($code === $locale) aria-current="true" @endif>{{\App\Language::name($code)}}</a>
@endforeach</div>
@endif
<main id="main" tabindex="-1">@yield('body')</main>
@stack('templates')
@if(config('institution.sections') && !isset($sections))
<p class="wrap"><a class="more" href="{{\App\Language::prefix($locale)}}/site-information">{{__('Site information')}}</a></p>
@endif
<footer></footer>
</body></html>
