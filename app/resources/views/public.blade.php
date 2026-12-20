<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? 'Every child belongs' }} · EmWeBe</title>
@foreach(['site','paper','gallery','motion'] as $css)
<link rel="stylesheet" href="{{\App\Asset::url('/assets/'.$css.'.css')}}">
@endforeach
<script>
window.publicSite = {
  language: @js($language ?? 'en'),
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
@if(config('app.turkish') && !empty($alternate))
<div class="wrap" role="group" aria-label="Content language">
<strong>{{strtoupper($language)}}</strong>
<a class="btn" href="{{$alternate}}" hreflang="{{$language==='tr'?'en':'tr'}}">{{$language==='tr'?'EN':'TR'}}</a>
</div>
@endif
<main id="main" tabindex="-1">@yield('body')</main>
@stack('templates')
@if(config('institution.sections') && !isset($sections))
<p class="wrap"><a class="more" href="/site-information">Site information</a></p>
@endif
<footer></footer>
</body></html>
