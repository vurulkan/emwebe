@extends($private?'layout':'public',['title'=>$rev->title])
@section('body')
@if($private)
<div class="reader stack reading"><a href="/portal">← Workspace</a><p>{{ucfirst($rev->state)}} · {{$p->locale==='tr'?'Turkish':'English'}}</p><h1>{{$rev->title}}</h1>
@else
<div class="wrap detail" lang="{{$p->locale}}">
@if(auth()->user()?->admin && auth()->user()->active)
<div class="admin-bar" role="region" aria-label="Administrator tools" lang="en"><p><strong>Live on the website.</strong> <span>Only administrators see this bar.</span></p>
<div class="admin-actions"><a href="/portal/posts/{{$p->id}}/preview">Open in portal</a>
<form method="post" action="/portal/posts/{{$p->id}}/withdraw">@csrf<input type="hidden" name="version" value="{{$p->live}}"><button onclick="return confirm('Remove this post from the website? It moves back to drafts.')">Unpublish</button></form></div></div>
@endif
<div class="trail"><a class="more" href="/{{$p->locale==='tr'?'?lang=tr':''}}#{{$p->kind}}">← Back to {{$p->kind==='activities'?'Activities':\App\Http\Controllers\PostController::TYPES[$p->kind]}}</a><button id="print" class="textbtn">Print</button></div>
<h1>{{$rev->title}}</h1>
<div class="spread"><aside class="sheet"><strong>{{$p->country}} · {{$p->city}}</strong><p>{{$p->school}}</p>
@if(!empty($data['age']))<p>Ages {{$data['age']}}</p>@endif
@if(isset($data['topic']))<div class="quick">{{$data['topic']}} · {{$data['duration']}} min</div>@endif
@if(!empty($data['materials']))<h2>Materials</h2><p>{{$data['materials']}}</p>@endif
</aside><div class="reading">
@if($media->isEmpty())<figure class="text-cover"><div class="photo pic{{$p->illustration}}" aria-hidden="true"></div><figcaption>AI-generated illustration</figcaption></figure>@endif
@endif
@if($private && isset($data['topic']))<p class="notice">{{$data['topic']}} · {{$data['duration']}} min</p>@endif
@if($private && !empty($data['materials']))<h2>Materials</h2><p>{{$data['materials']}}</p>@endif
@if(isset($data['position']))<p>Part {{$data['position']}}</p>@endif
@if(!empty($data['cover'])) @include('attachment',['m'=>$media[$data['cover']],'priority'=>true]) @endif
@foreach($data['blocks'] as $block)
@switch($block['type'])
@case('media')@if($media[$block['text']]->kind==='file') @break @endif @include('attachment',['m'=>$media[$block['text']]]) @break
@case('gallery')
<div class="inline-photos">@foreach(explode(',',$block['text']) as $photo) @include('attachment',['m'=>$media[$photo]]) @endforeach</div>
@break
@case('heading')<h2>{{$block['text']}}</h2>@break
@case('link')@if(\App\MediaUpload::youtubeId($block['text'])) @break @endif<a href="{{$block['text']}}" target="_blank" rel="noopener noreferrer">{{$block['text']}} ↗</a>@break
@case('list')<ol>@foreach(explode("\n",$block['text']) as $line)<li>{{$line}}</li>@endforeach</ol>@break
@default<p class="story">{{$block['text']}}</p>
@endswitch
@endforeach
@if(!empty($data['adapt']))<h2>Ways to adapt</h2><p>{{$data['adapt']}}</p>@endif
@if(isset($data['url']))<a href="{{$data['url']}}" target="_blank" rel="noopener noreferrer">Open Padlet · Board {{$data['board']}} ↗</a>@endif
@php($linkedVideos=collect($data['blocks'])->where('type','link')->map(fn($b)=>\App\MediaUpload::youtubeId($b['text']))->filter()->unique()->values())
@foreach([['Photo gallery','gallery',['image']],['Video gallery','video-gallery',['video','youtube']],['Files','file-list',['file']]] as [$heading,$class,$kinds])
@php($group=$media->whereIn('kind',$kinds)->filter(fn($item)=>\App\MediaAccess::available($item)))
@php($extra=$class==='video-gallery'?$linkedVideos:collect())
@if($group->count() || $extra->count())
<section><h2>{{$heading}}</h2><div class="{{$class}}">@foreach($group as $m) @include('attachment') @endforeach
@foreach($extra as $video)<figure>
<button type="button" class="external" data-youtube="{{$video}}">Load YouTube player</button>
<a class="external" target="_blank" rel="noopener noreferrer" href="https://www.youtube.com/watch?v={{$video}}">Watch on YouTube ↗</a>
<figcaption>YouTube video {{$loop->iteration}}</figcaption></figure>@endforeach</div></section>
@endif
@endforeach
@if(!$private && $p->kind==='news')<a class="external end-link" href="/{{$p->locale==='tr'?'?lang=tr':''}}#news">Browse News →</a>@endif
@if($related->count())<section class="related-activities stack"><h2>Related activities</h2><div class="cards">@foreach($related as $item) @include('tile') @endforeach</div></section>@endif
@if($private)
<div class="panel stack">
@if($p->live)<a href="{{\App\Http\Controllers\PostController::url($p)}}" target="_blank" rel="noopener">View live page ↗</a>@endif
@if(auth()->user()->admin||$rev->state!=='pending')<a href="/portal/posts/{{$p->id}}">Edit post</a>@endif
@if(auth()->user()->admin)
<form class="stack" action="/portal/posts/{{$p->id}}/decision" method="post">@csrf<input type="hidden" name="version" value="{{$rev->id}}">
@if($rev->state==='pending')<label>Feedback for the author<textarea name="feedback"></textarea></label>
<div class="row"><button class="soft" name="action" value="returned">Request changes</button>
<button class="btn" name="action" value="published" data-confirm="Publish this version?">Publish</button></div>@endif
@if($p->live)<button name="action" value="withdrawn" data-confirm="Remove this post from the website?">Move to draft</button>@endif</form>
@elseif($rev->state==='draft')
<form method="post" action="/portal/posts/{{$p->id}}/submit">@csrf<input type="hidden" name="version" value="{{$rev->id}}"><button class="btn">Send for review</button></form>
@endif
@if($media->count() && \App\Settings::permissions())<details><summary>Permission to publish ({{$media->count()}})</summary>@foreach($media as $m)<p>{{$m->name}} · record {{$m->permission ?: 'missing'}} · {{$m->revoked_at?'Revoked':(\App\MediaAccess::available($m)?'valid until ':'expired ').$m->expires}}</p>@endforeach</details>@endif
<h2>Revision history</h2>
@foreach($history as $event)<details><summary>{{$event->created_at}} · {{$event->name}} · {{$event->state}}</summary>
<strong>{{$event->title}}</strong><p>{{$event->feedback}}</p>@foreach(json_decode($event->content)->blocks as $b)<p>{{$b->text}}</p>@endforeach</details>@endforeach
</div>@else</div></div>@endif</div>
@endsection
