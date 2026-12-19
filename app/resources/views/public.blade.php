<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? 'Every child belongs' }} · EmWeBe</title>
@foreach(['site','paper','gallery','motion'] as $css)
<link rel="stylesheet" href="/assets/{{$css}}.css">
@endforeach
<script>
window.publicSite = {
  portal: @js(auth()->check() ? '/portal' : '/login'),
  samples: @js($samples ?? false),
  detail: @js(isset($rev)),
  posts: @js($posts ?? [])
};
</script>
@foreach(['common','examples','gallery','paper'] as $js)
<script defer src="/assets/{{$js}}.js"></script>
@endforeach
</head>
<body class="paper" id="home">
<header></header>
<main id="main" tabindex="-1">@yield('body')</main>
@stack('templates')
<footer></footer>
</body></html>
