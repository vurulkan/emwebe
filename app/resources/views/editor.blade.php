@extends('layout', ['title' => __($p ? 'Edit post' : 'New post')])
@section('body')
@php
$kind=$source?->kind??$p?->kind??old('kind','');
$types=\App\Http\Controllers\PostController::TYPES;
@endphp
<a href="/portal">← {{__('Workspace')}}</a>
<h1>{{__($p?'Edit post':'New post')}}</h1>
@if($rev?->feedback)<p class="notice">{{$rev->feedback}}</p>@endif
@if($alternates)
<div class="row" id="postLanguage" role="group" aria-label="{{__('Post language')}}" @if(!$p && !$source) hidden @endif>
<strong>{{strtoupper($language)}}</strong>
@foreach($alternates as $code => $href)<a class="soft" target="_blank" rel="noopener" href="{{$href}}" hreflang="{{$code}}" title="{{\App\Language::name($code)}}">{{strtoupper($code)}}</a>@endforeach
<span>{{__('Opens in a new tab. Each language is reviewed separately.')}}</span>
</div>
@endif
<form id="composer" action="/portal/posts{{$p?'/'.$p->id:''}}" method="post" class="stack">@csrf
@if($source)<input type="hidden" name="translate" value="{{$source->id}}">@endif
<input type="hidden" name="version" value="{{$rev?->id}}">
<div class="columns">
<div class="panel stack">
<label>{{__('Title')}}<input required name="title" maxlength="200" value="{{old('title',$rev?->title)}}"></label>
<div class="row between"><h2>{{__('Content')}}</h2><button class="soft" type="button" id="undo" disabled hidden>{{__('Undo removal')}}</button></div>
<script>window.postMedia=@js($library);</script>
<input type="hidden" name="cover" value="{{old('cover',$data['cover']??'')}}">
<div id="coverView" class="row"></div>
<span class="sr" role="status" id="blockUpdate"></span>
<div id="blocks" class="stack">
@foreach(old('blocks',$data['blocks']??[['type'=>'paragraph','text'=>'']]) as $block)
<div class="block stack">
<div class="row">
<select aria-label="{{__('Block type')}}" name="blocks[{{$loop->index}}][type]">@foreach(['paragraph','heading','list','link'] as $type)<option value="{{$type}}" @selected($type===$block['type'])>{{__(ucfirst($type))}}</option>@endforeach
@foreach(['media','gallery'] as $type)<option hidden value="{{$type}}" @selected($type===$block['type'])>{{__(ucfirst($type))}}</option>@endforeach</select>
<span class="block-tools"><button type="button" class="icon-btn" data-move="up" aria-label="{{__('Move up')}}" title="{{__('Move up')}}">↑</button>
<button type="button" class="icon-btn" data-move="down" aria-label="{{__('Move down')}}" title="{{__('Move down')}}">↓</button>
<button type="button" class="icon-btn" data-move="remove" aria-label="{{__('Remove block')}}" title="{{__('Remove')}}">×</button></span>
</div><textarea rows="5" aria-label="{{__('Block text')}}" required name="blocks[{{$loop->index}}][text]">{{$block['text']}}</textarea></div>
@endforeach
</div>
<div class="add-bar" role="group" aria-label="{{__('Add to the post')}}">
<button class="soft" type="button" id="addBlock" data-add="paragraph">+ {{__('Text')}}</button>
<button class="soft" type="button" data-add="heading">+ {{__('Heading')}}</button>
<button class="soft" type="button" data-add="list">+ {{__('List')}}</button>
<button class="soft" type="button" data-add="link">+ {{__('Link')}}</button>
<button class="btn" type="button" id="openLibrary">+ {{__('Photos, videos or files')}}</button></div>
</div>
<aside class="panel stack sticky-side"><h2>{{__('Post settings')}}</h2>
<label>{{__('School')}}<select name="school_id" required @disabled($p)>@foreach($source ? $schools->where('id',$source->school_id) : $schools as $s)<option value="{{$s->id}}" @selected(old('school_id',$p?->school_id)==$s->id)>{{$s->city}} · {{$s->name}}</option>@endforeach</select></label>
@if(!$p && !$source)<p>{{__('Choose your school and type before saving. Both are fixed after the first save.')}}</p>@endif
<label>{{__('Content type')}}<select name="kind" id="kind" required @disabled($p)>@unless($source)<option value="">{{__('Choose a content type')}}</option>@endunless @foreach($source ? [$kind=>$types[$kind]] : $types as $key=>$label)<option value="{{$key}}" @selected($kind===$key)>{{__($label)}}</option>@endforeach</select></label>
<fieldset data-kind="activities" class="stack">
<label>{{__('Category')}}<select name="topic">@foreach(\App\Http\Controllers\PostController::TOPICS as $topic)<option value="{{$topic}}" @selected(old('topic',$data['topic']??'')===$topic)>{{__($topic)}}</option>@endforeach</select></label>
<label>{{__('Age group (optional)')}}<select name="age"><option value="">{{__('Not specified')}}</option>
@foreach(\App\Http\Controllers\PostController::AGES as $age)<option @selected(old('age',$data['age']??'')===$age)>{{$age}}</option>@endforeach
</select></label>
<label>{{__('Duration in minutes')}}<input name="duration" type="number" min="1" max="1440" required value="{{old('duration',$data['duration']??20)}}"></label>
<label>{{__('Materials')}}<textarea name="materials">{{old('materials',$data['materials']??'')}}</textarea></label>
<label>{{__('Ways to adapt')}}<textarea name="adapt">{{old('adapt',$data['adapt']??'')}}</textarea></label></fieldset>
<fieldset data-kind="guidebook course"><label>{{__('Position')}}<input required type="number" name="position" min="1" value="{{old('position',$data['position']??1)}}"></label></fieldset>
<fieldset data-kind="padlet" class="stack"><label>{{__('Board')}}<select name="board"><option>1</option><option @selected(old('board',$data['board']??1)==2)>2</option></select></label>
<label>{{__('Padlet link')}}<input required name="url" type="url" value="{{old('url',$data['url']??'')}}"></label></fieldset>
<fieldset data-kind="news" class="stack"><legend>{{__('Related activities')}}</legend>
<div id="chosen">@foreach($selected as $item)<button type="button" class="soft">{{$item['title']}} ×<input type="hidden" name="related[]" value="{{$item['id']}}"></button>@endforeach</div>
<label>{{__('Title, country or category')}}<input type="search" id="lookup"></label>
<div id="resultsList"></div><div class="row"><button class="soft" type="button" id="prev" aria-label="{{__('Previous results')}}">←</button><span role="status" id="count"></span><button class="soft" type="button" id="next" aria-label="{{__('Next results')}}">→</button></div>
</fieldset></aside></div>
<div class="row panel sticky"><span id="saveState" role="status">{{\App\Language::name($language)}}</span>
@unless(auth()->user()->admin)<button class="soft" name="intent" value="draft">{{__('Save draft')}}</button>@endunless
<button class="btn" name="intent" value="preview">{{__(auth()->user()->admin?'Save for review':'Save & preview')}}</button>
</div></form>
@include('picker',['editing'=>true])
@endsection
