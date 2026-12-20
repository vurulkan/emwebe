@extends('layout', ['title' => __($p ? 'Edit post' : 'New post')])
@section('body')
@php
$kind=$source?->kind??$p?->kind??old('kind','');
$types=\App\Http\Controllers\PostController::TYPES;
@endphp
<a href="/portal">← {{__('Workspace')}}</a>
<h1>{{__($p?'Edit post':'New post')}}</h1>
@if($rev?->feedback)<p class="notice">{{$rev->feedback}}</p>@endif
@if($tabs)
<nav class="lang-tabs" id="postLanguage" aria-label="{{__('Post language')}}" @if(!$p && !$source) hidden @endif>
@foreach($tabs as $code => $tab)
@if($tab['href'])<a href="{{$tab['href']}}" hreflang="{{$code}}" data-leave>@else<span aria-current="page">@endif
<b>{{\App\Language::name($code)}}</b> <small>{{$tab['state']}}</small>
@if($tab['href'])</a>@else</span>@endif
@endforeach
@if($missing)<details class="add-language"><summary>+ {{__('Add language')}}</summary>
@foreach($missing as $code => $href)<a href="{{$href}}" hreflang="{{$code}}" data-leave>{{\App\Language::name($code)}}</a>@endforeach
</details>@endif
</nav>
<p class="hint">{{__('Each language version is reviewed separately.')}}</p>
@endif
@if($reference)<p class="notice">{{__('All language versions share photos and post settings. You can replace files, videos and links in this version.')}}</p>@endif
@if($leftover)<details class="notice" open><summary>{{__('Earlier text no longer matches the structure of the English post. Copy any parts you want to keep before saving.')}}</summary>@foreach($leftover as $text)<p>{{$text}}</p>@endforeach</details>@endif
<form id="composer" @if($reference) data-translation @endif action="/portal/posts{{$p?'/'.$p->id:''}}" method="post" class="stack">@csrf
@if($source)
<input type="hidden" name="translate" value="{{$source->id}}">
<input type="hidden" name="lang" value="{{$language}}">
@endif
<input type="hidden" name="version" value="{{$rev?->id}}">
<div class="columns">
<div class="panel stack">
@if($reference)<details class="reference" lang="en" open><summary>English @include('change', ['change' => $changes['title'] ?? null])</summary>{{$reference['title']}}@include('change-earlier', ['change' => $changes['title'] ?? null])</details>@endif
<label>{{__('Title')}}<input required name="title" maxlength="200" value="{{old('title',$rev?->title)}}"></label>
<div class="row between"><h2>{{__('Content')}}</h2><button class="soft" type="button" id="undo" disabled hidden>{{__('Undo removal')}}</button></div>
<script>window.postMedia=@js($library);window.mediaTexts=@js($mediaTexts);window.mediaSource=@js($reference ? $mediaSource : []);</script>
<input type="hidden" name="cover" value="{{old('cover',$data['cover']??'')}}">
<div id="coverView" class="row"></div>
<span class="sr" role="status" id="blockUpdate"></span>
<div id="blocks" class="stack">
@foreach($reference ? $data['blocks'] : old('blocks',$data['blocks']??[['type'=>'paragraph','text'=>'']]) as $block)
<div class="block stack">
<div class="row">
<select aria-label="{{__('Block type')}}" name="blocks[{{$loop->index}}][type]">@foreach(['paragraph','heading','list','link'] as $type)<option value="{{$type}}" @selected($type===$block['type'])>{{__(ucfirst($type))}}</option>@endforeach
@foreach(['media','gallery'] as $type)<option hidden value="{{$type}}" @selected($type===$block['type'])>{{__(ucfirst($type))}}</option>@endforeach</select>
<span class="block-tools"><button type="button" class="icon-btn" data-move="up" aria-label="{{__('Move up')}}" title="{{__('Move up')}}">↑</button>
<button type="button" class="icon-btn" data-move="down" aria-label="{{__('Move down')}}" title="{{__('Move down')}}">↓</button>
<button type="button" class="icon-btn" data-move="remove" aria-label="{{__('Remove block')}}" title="{{__('Remove')}}">×</button></span>
</div>@if($reference && in_array($block['type'],\App\Http\Controllers\PostController::TEXT_BLOCKS))<details class="reference" lang="en" open><summary>English · {{__(ucfirst($block['type']))}} @include('change', ['change' => $changes[$loop->index] ?? null])</summary>{{$reference['blocks'][$loop->index]['text']}}@include('change-earlier', ['change' => $changes[$loop->index] ?? null])</details>@endif
<textarea rows="5" aria-label="{{__('Block text')}}" required name="blocks[{{$loop->index}}][text]">{{$block['text']}}</textarea>
@if($reference && $block['type']==='media' && in_array($library[$block['text']]->kind ?? '', ['file','video','youtube'], true))<button type="button" class="soft" data-replace="{{$library[$block['text']]->kind === 'file' ? 'file' : 'video'}}">{{__('Replace for this language')}}</button>@endif
</div>
@endforeach
</div>
<div class="add-bar" role="group" @if($reference) hidden @endif aria-label="{{__('Add to the post')}}">
<button class="soft" type="button" id="addBlock" data-add="paragraph">+ {{__('Text')}}</button>
<button class="soft" type="button" data-add="heading">+ {{__('Heading')}}</button>
<button class="soft" type="button" data-add="list">+ {{__('List')}}</button>
<button class="soft" type="button" data-add="link">+ {{__('Link')}}</button>
<button class="btn" type="button" id="openLibrary">+ {{__('Photos, videos or files')}}</button></div>
<section class="stack" id="mediaTexts" data-language="{{$language}}" hidden>
<h2>{{__('Media descriptions and transcripts')}} · <span lang="{{$language}}">{{\App\Language::name($language)}}</span></h2>
@if($reference)<p class="hint">{{__('If you leave a field blank, readers will see the English text when available.')}}</p>@endif
<div class="stack" id="mediaFields"></div>
</section>
</div>
<aside class="panel stack sticky-side"><h2>{{__('Post settings')}}</h2>
<label>{{__('School')}}<select name="school_id" required @disabled($p)>@foreach($source ? $schools->where('id',$source->school_id) : $schools as $s)<option value="{{$s->id}}" @selected(old('school_id',$p?->school_id)==$s->id)>{{$s->city}} · {{$s->name}}</option>@endforeach</select></label>
@if(!$p && !$source)<p>{{__('Choose your school and content type before saving. You cannot change them after the first save.')}}</p>@endif
<label>{{__('Content type')}}<select name="kind" id="kind" required @disabled($p)>@unless($source)<option value="">{{__('Choose a content type')}}</option>@endunless @foreach($source ? [$kind=>$types[$kind]] : $types as $key=>$label)<option value="{{$key}}" @selected($kind===$key)>{{__($label)}}</option>@endforeach</select></label>
<fieldset data-kind="activities" class="stack">
<label>{{__('Category')}}<select name="topic" @disabled($reference)>@foreach(\App\Http\Controllers\PostController::TOPICS as $topic)<option value="{{$topic}}" @selected(old('topic',$data['topic']??'')===$topic)>{{__($topic)}}</option>@endforeach</select></label>
<label>{{__('Age group (optional)')}}<select name="age" @disabled($reference)><option value="">{{__('Not specified')}}</option>
@foreach(\App\Http\Controllers\PostController::AGES as $age)<option @selected(old('age',$data['age']??'')===$age)>{{$age}}</option>@endforeach
</select></label>
<label>{{__('Duration in minutes')}}<input name="duration" type="number" min="1" max="1440" required @disabled($reference) value="{{old('duration',$data['duration']??20)}}"></label>
@if($reference && ($reference['materials']??''))<details class="reference" lang="en" open><summary>English @include('change', ['change' => $changes['materials'] ?? null])</summary>{{$reference['materials']}}@include('change-earlier', ['change' => $changes['materials'] ?? null])</details>@endif
<label>{{__('Materials')}}<textarea name="materials">{{old('materials',$data['materials']??'')}}</textarea></label>
@if($reference && ($reference['adapt']??''))<details class="reference" lang="en" open><summary>English @include('change', ['change' => $changes['adapt'] ?? null])</summary>{{$reference['adapt']}}@include('change-earlier', ['change' => $changes['adapt'] ?? null])</details>@endif
<label>{{__('Ways to adapt')}}<textarea name="adapt">{{old('adapt',$data['adapt']??'')}}</textarea></label></fieldset>
<fieldset data-kind="guidebook course"><label>{{__('Position')}}<input required type="number" name="position" @disabled($reference) min="1" value="{{old('position',$data['position']??1)}}"></label></fieldset>
<fieldset data-kind="padlet" class="stack"><label>{{__('Board')}}<select name="board" @disabled($reference)><option>1</option><option @selected(old('board',$data['board']??1)==2)>2</option></select></label>
<label>{{__('Padlet link')}}<input required name="url" @disabled($reference) type="url" value="{{old('url',$data['url']??'')}}"></label></fieldset>
<fieldset data-kind="news" class="stack"><legend>{{__('Related activities')}}</legend>
<div id="chosen">@foreach($selected as $item)<button type="button" class="soft">{{$item['title']}} ×<input type="hidden" name="related[]" value="{{$item['id']}}"></button>@endforeach</div>
<label @if($reference) hidden @endif>{{__('Title, country or category')}}<input type="search" id="lookup"></label>
<div id="resultsList"></div><div class="row" @if($reference) hidden @endif><button class="soft" type="button" id="prev" aria-label="{{__('Previous results')}}">←</button><span role="status" id="count"></span><button class="soft" type="button" id="next" aria-label="{{__('Next results')}}">→</button></div>
</fieldset></aside></div>
<div class="row panel sticky"><span id="saveState" role="status">{{\App\Language::name($language)}}</span>
@unless(auth()->user()->admin)<button class="soft" name="intent" value="draft">{{__('Save draft')}}</button>@endunless
<button class="btn" name="intent" value="preview">{{__(auth()->user()->admin?'Save for review':'Save & preview')}}</button>
</div></form>
@include('picker',['editing'=>true])
@endsection
