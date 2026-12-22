<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install EmWeBe</title>
<link rel="stylesheet" href="/assets/site.css"><link rel="stylesheet" href="/assets/paper.css"><link rel="stylesheet" href="/assets/portal.css"><link rel="stylesheet" href="/portal.css">
</head>
<body class="in-portal"><main class="wrap" style="max-width:540px">
<form method="post" action="/install" class="panel stack">
@include('brand')
<h1>Set up EmWeBe</h1>
<p>Use an empty database. This will create the tables, six partner schools and your first administrator account.</p>
@if($message)<p role="alert" class="notice">{{$message}}</p>@endif
<label>Installation key from .env<input required type="password" autocomplete="off" name="token"></label>
<label>Administrator name<input required name="name" maxlength="100" autocomplete="name"></label>
<label>Email<input type="email" required name="email" autocomplete="email"></label>
<label>Password (12–72 characters)<input type="password" required name="password" minlength="12" maxlength="72" autocomplete="new-password"></label>
<label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
<button class="btn">Create tables and administrator</button>
</form></main></body></html>
