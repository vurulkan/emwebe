@extends('layout', ['title' => $p ? 'Edit post' : 'New post'])
@section('body')
@php
$kind=$source?->kind??$p?->kind??old('kind','');
$types=\App\Http\Controllers\PostController::TYPES;
@endphp
<a href="/portal">← Workspace</a>
<h1>{{$p?'Edit post':'New post'}}</h1>
@if($rev?->feedback)<p class="notice">{{$rev->feedback}}</p>@endif
@if($alternate || $source || (config('app.turkish') && !$p))
<div class="row" id="postLanguage" role="group" aria-label="Post language" @if(!$alternate && !$source) hidden @endif>
<strong>{{strtoupper($language)}}</strong>
<a class="soft" target="_blank" rel="noopener" href="{{$alternate ?? ($source ? '/portal/posts/'.$source->id.'/preview' : '#')}}">{{$language==='en'?'TR':'EN'}}</a>
<span>Opens in a new tab. Each language is reviewed separately.</span>
</div>
@endif
<form id="composer" action="/portal/posts{{$p?'/'.$p->id:''}}" method="post" class="stack">@csrf
@if($source)<input type="hidden" name="translate" value="{{$source->id}}">@endif
<input type="hidden" name="version" value="{{$rev?->id}}">
<div class="columns">
<div class="panel stack">
<label>Title<input required name="title" maxlength="200" value="{{old('title',$rev?->title)}}"></label>
<div class="row between"><h2>Content</h2><button class="soft" type="button" id="undo" disabled hidden>Undo removal</button></div>
<script>window.postMedia=@js($library);</script>
<input type="hidden" name="cover" value="{{old('cover',$data['cover']??'')}}">
<div id="coverView" class="row"></div>
<span class="sr" role="status" id="blockUpdate"></span>
<div id="blocks" class="stack">
@foreach(old('blocks',$data['blocks']??[['type'=>'paragraph','text'=>'']]) as $block)
<div class="block stack">
<div class="row">
<select aria-label="Block type" name="blocks[{{$loop->index}}][type]">@foreach(['paragraph','heading','list','link'] as $type)<option value="{{$type}}" @selected($type===$block['type'])>{{ucfirst($type)}}</option>@endforeach
@foreach(['media','gallery'] as $type)<option hidden value="{{$type}}" @selected($type===$block['type'])>{{ucfirst($type)}}</option>@endforeach</select>
<span class="block-tools"><button type="button" class="icon-btn" data-move="up" aria-label="Move up" title="Move up">↑</button>
<button type="button" class="icon-btn" data-move="down" aria-label="Move down" title="Move down">↓</button>
<button type="button" class="icon-btn" data-move="remove" aria-label="Remove block" title="Remove">×</button></span>
</div><textarea rows="5" aria-label="Block text" required name="blocks[{{$loop->index}}][text]">{{$block['text']}}</textarea></div>
@endforeach
</div>
<div class="add-bar" role="group" aria-label="Add to the post">
<button class="soft" type="button" id="addBlock" data-add="paragraph">+ Text</button>
<button class="soft" type="button" data-add="heading">+ Heading</button>
<button class="soft" type="button" data-add="list">+ List</button>
<button class="soft" type="button" data-add="link">+ Link</button>
<button class="btn" type="button" id="openLibrary">+ Photos, videos or files</button></div>
</div>
<aside class="panel stack sticky-side"><h2>Post settings</h2>
<label>School<select name="school_id" required @disabled($p)>@foreach($source ? $schools->where('id',$source->school_id) : $schools as $s)<option value="{{$s->id}}" @selected(old('school_id',$p?->school_id)==$s->id)>{{$s->city}} · {{$s->name}}</option>@endforeach</select></label>
@if(!$p && !$source)<p>Choose your school and type before saving. Both are fixed after the first save.</p>@endif
<label>Content type<select name="kind" id="kind" required @disabled($p)>@unless($source)<option value="">Choose a content type</option>@endunless @foreach($source ? [$kind=>$types[$kind]] : $types as $key=>$label)<option value="{{$key}}" @selected($kind===$key)>{{$label}}</option>@endforeach</select></label>
<fieldset data-kind="activities" class="stack">
<label>Category<select name="topic">@foreach(\App\Http\Controllers\PostController::TOPICS as $topic)<option @selected(old('topic',$data['topic']??'')===$topic)>{{$topic}}</option>@endforeach</select></label>
<label>Age group (optional)<select name="age"><option value="">Not specified</option>
@foreach(\App\Http\Controllers\PostController::AGES as $age)<option @selected(old('age',$data['age']??'')===$age)>{{$age}}</option>@endforeach
</select></label>
<label>Duration in minutes<input name="duration" type="number" min="1" max="1440" required value="{{old('duration',$data['duration']??20)}}"></label>
<label>Materials<textarea name="materials">{{old('materials',$data['materials']??'')}}</textarea></label>
<label>Ways to adapt<textarea name="adapt">{{old('adapt',$data['adapt']??'')}}</textarea></label></fieldset>
<fieldset data-kind="guidebook course"><label>Position<input required type="number" name="position" min="1" value="{{old('position',$data['position']??1)}}"></label></fieldset>
<fieldset data-kind="padlet" class="stack"><label>Board<select name="board"><option>1</option><option @selected(old('board',$data['board']??1)==2)>2</option></select></label>
<label>Padlet link<input required name="url" type="url" value="{{old('url',$data['url']??'')}}"></label></fieldset>
<fieldset data-kind="news" class="stack"><legend>Related activities</legend>
<div id="chosen">@foreach($selected as $item)<button type="button" class="soft">{{$item['title']}} ×<input type="hidden" name="related[]" value="{{$item['id']}}"></button>@endforeach</div>
<label>Title, country or category<input type="search" id="lookup"></label>
<div id="resultsList"></div><div class="row"><button class="soft" type="button" id="prev" aria-label="Previous results">←</button><span role="status" id="count"></span><button class="soft" type="button" id="next" aria-label="Next results">→</button></div>
</fieldset></aside></div>
<div class="row panel sticky"><span id="saveState" role="status">{{$language==='en'?'English':'Turkish'}}</span>
@unless(auth()->user()->admin)<button class="soft" name="intent" value="draft">Save draft</button>@endunless
<button class="btn" name="intent" value="preview">{{auth()->user()->admin?'Save for review':'Save & preview'}}</button>
</div></form>
@include('picker',['editing'=>true])
@endsection
