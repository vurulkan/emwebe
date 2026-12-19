<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? 'EmWeBe' }} · EmWeBe</title>
<link rel="stylesheet" href="/assets/site.css"><link rel="stylesheet" href="/assets/paper.css">
<link rel="stylesheet" href="/assets/motion.css"><link rel="stylesheet" href="/portal.css">
<script src="/portal.js" defer></script></head>
<body class="paper"><header><div class="wrap bar">
<a class="logo" href="/" aria-label="EmWeBe home"><img src="/erasmus-logo.png" alt="Erasmus+"><span class="children"><img src="/emwebe_logo.png" alt=""></span><b><span>Em</span><span>We</span><span>Be</span></b></a>
<div class="row">@auth<a href="/portal">My workspace</a>@if(auth()->user()->admin)<a href="/people">People</a>@endif
<form method="post" action="/logout">@csrf<button>Sign out</button></form>
@else<a class="btn" href="/login">Partner portal</a>@endauth</div></div></header>
<main id="main" class="wrap">
@if(session('status'))<p class="notice" role="status">{{session('status')}}</p>@endif
@if($errors->any())<div class="notice error" role="alert">@foreach($errors->all() as $error)<p>{{$error}}</p>@endforeach</div>@endif
@yield('body')
</main></body></html>