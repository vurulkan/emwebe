{{-- Language menu (M7.8): globe and current code, each language in its own name. With $links each item is a link (site, sign-in); without, it saves the account's language. $english lists languages shown in English here. --}}
@php($current = $current ?? app()->getLocale())
<details class="lang-menu">
<summary><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M2 12h20M12 2c3 3 4.5 6.5 4.5 10s-1.5 7-4.5 10c-3-3-4.5-6.5-4.5-10S9 5 12 2"/></svg><span class="sr">{{__('Language')}}: {{\App\Language::name($current)}}</span><span aria-hidden="true">{{strtoupper($current)}}</span><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg></summary>
<ul>
@foreach(\App\Language::enabled() as $code)
<li>@isset($links)<a lang="{{$code}}" hreflang="{{$code}}" href="{{$links[$code]}}" data-language="{{$code}}" @if($code === $current) aria-current="true" @endif>{{\App\Language::name($code)}}@if(in_array($code, $english ?? [], true))<small lang="en"> · English</small>@endif</a>
@else<form method="post" action="/portal/account/language">@csrf<button name="locale" value="{{$code}}" lang="{{$code}}" @if($code === $current) aria-current="true" @endif>{{\App\Language::name($code)}}</button></form>@endisset</li>
@endforeach
</ul></details>
