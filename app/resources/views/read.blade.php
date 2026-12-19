@extends('layout',['title'=>$rev->title])
@section('body')
<div class="reader stack">
@if($private)<a href="/portal">← Workspace</a><p>{{ucfirst($rev->state)}} · English</p>
@else<a href="/">← Home</a><p>{{$p->country}} · {{$p->city}}</p>@endif
<h1>{{$rev->title}}</h1>
@if(!$private && auth()->user()?->admin && auth()->user()->active)
<form method="post" action="/portal/posts/{{$p->id}}/withdraw">@csrf<input type="hidden" name="version" value="{{$p->live}}"><button class="soft" data-confirm="Remove this published version?">Unpublish</button></form>
@endif
@if(isset($data['topic']))<p class="notice">{{$data['topic']}} · {{$data['duration']}} min</p>@endif
@if(!empty($data['materials']))<h2>Materials</h2><p>{{$data['materials']}}</p>@endif
@if(isset($data['position']))<p>Part {{$data['position']}}</p>@endif
@foreach($data['blocks'] as $block)
@switch($block['type'])
@case('heading')<h2>{{$block['text']}}</h2>@break
@case('link')<a href="{{$block['text']}}" rel="noopener noreferrer">{{$block['text']}} ↗</a>@break
@case('list')<ol>@foreach(explode("\n",$block['text']) as $line)<li>{{$line}}</li>@endforeach</ol>@break
@default<p class="story">{{$block['text']}}</p>
@endswitch
@endforeach
@if(!empty($data['adapt']))<h2>Ways to adapt</h2><p>{{$data['adapt']}}</p>@endif
@if(isset($data['url']))<a href="{{$data['url']}}">Open Padlet · Board {{$data['board']}} ↗</a>@endif
@if(!$private && $p->kind==='news')<a href="/?kind=news">Browse News →</a>@endif
@if($related->count())<section class="related-activities stack"><h2>Related activities</h2><div class="tiles">@foreach($related as $item) @include('tile') @endforeach</div></section>@endif
@if($private)
<div class="panel stack">
@if($p->live)<a href="{{\App\Http\Controllers\PostController::url($p)}}">View published version</a>@endif
@if(auth()->user()->admin||$rev->state!=='pending')<a href="/portal/posts/{{$p->id}}">Edit post</a>@endif
@if(auth()->user()->admin)
<form class="stack" action="/portal/posts/{{$p->id}}/decision" method="post">@csrf<input type="hidden" name="version" value="{{$rev->id}}">
@if($rev->state==='pending')<label>Feedback for the author<textarea name="feedback"></textarea></label>
<div class="row"><button class="soft" name="action" value="returned">Request changes</button>
<button class="btn" name="action" value="published" data-confirm="Publish this version?">Publish</button></div>@endif
@if($p->live)<button name="action" value="withdrawn" data-confirm="Remove this post from the website?">Unpublish</button>@endif</form>
@elseif($rev->state==='draft')
<form method="post" action="/portal/posts/{{$p->id}}/submit">@csrf<input type="hidden" name="version" value="{{$rev->id}}"><button class="btn">Send for review</button></form>
@endif
<h2>Revision history</h2>
@foreach($history as $event)<details><summary>{{$event->created_at}} · {{$event->name}} · {{$event->state}}</summary>
<strong>{{$event->title}}</strong><p>{{$event->feedback}}</p>@foreach(json_decode($event->content)->blocks as $b)<p>{{$b->text}}</p>@endforeach</details>@endforeach
</div>@endif</div>
@endsection
