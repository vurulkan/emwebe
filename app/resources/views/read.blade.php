@extends($private?'layout':'public',['title'=>$rev->title])
@section('body')
@if($private)
<div class="reader stack reading"><a href="/portal">← {{__('Workspace')}}</a><p>{{__(\App\Http\Controllers\PostController::STATES[$rev->state] ?? ucfirst($rev->state))}} · {{\App\Language::name($p->locale)}}</p><h1>{{$rev->title}}</h1>
@else
{{-- An English post inside another language: the page speaks that language, the post text is marked English. --}}
@php($text = $p->locale !== app()->getLocale() ? ' lang='.$p->locale : '')
<div class="wrap detail">
@if(auth()->user()?->admin && auth()->user()->active)
<div class="admin-bar" role="region" aria-label="{{__('Administrator tools')}}"><p><strong>{{__('Live on the website.')}}</strong> <span>{{__('Only administrators see this bar.')}}</span></p>
<div class="admin-actions"><a href="/portal/posts/{{$p->id}}/preview">{{__('Open in portal')}}</a>
<form method="post" action="/portal/posts/{{$p->id}}/withdraw">@csrf<input type="hidden" name="version" value="{{$p->live}}"><button onclick="return confirm(@js(__('Remove this post from the website? It moves back to drafts.')))">{{__('Unpublish')}}</button></form></div></div>
@endif
<div class="trail"><a class="more" href="{{\App\Language::prefix(app()->getLocale()) ?: '/'}}#{{$p->kind}}">← {{__('Back to :section', ['section' => __($p->kind==='activities'?'Activities':\App\Http\Controllers\PostController::TYPES[$p->kind])])}}</a><button id="print" class="textbtn">{{__('Print')}}</button></div>
<h1{{$text}}>{{$rev->title}}</h1>
<div class="spread"><aside class="sheet"><strong>{{__($p->country)}} · {{$p->city}}</strong><p>{{$p->school}}</p>
@if(!empty($data['age']))<p>{{__('Ages :age', ['age' => $data['age']])}}</p>@endif
@if(isset($data['topic']))<div class="quick">{{__($data['topic'])}} · {{__(':n min', ['n' => $data['duration']])}}</div>@endif
@if(!empty($data['materials']))<h2>{{__('Materials')}}</h2><p{{$text}}>{{$data['materials']}}</p>@endif
@if(!empty($data['adapt']))<h2>{{__('Ways to adapt')}}</h2><p{{$text}}>{{$data['adapt']}}</p>@endif
</aside><div class="reading">
@if($media->isEmpty())<figure class="text-cover"><div class="photo pic{{$p->illustration}}" aria-hidden="true"></div><figcaption>{{__('AI-generated illustration')}}</figcaption></figure>@endif
@endif
@if($private && isset($data['topic']))<p class="notice">{{__($data['topic'])}} · {{__(':n min', ['n' => $data['duration']])}}</p>@endif
@if($private && !empty($data['materials']))<h2>{{__('Materials')}}</h2><p>{{$data['materials']}}</p>@endif
@if($private && !empty($data['adapt']))<h2>{{__('Ways to adapt')}}</h2><p>{{$data['adapt']}}</p>@endif
@if(isset($data['position']))<p>{{__('Part :n', ['n' => $data['position']])}}</p>@endif
@if(!empty($data['cover'])) @include('attachment',['m'=>$media[$data['cover']],'priority'=>true]) @endif
@php($shownVideos=collect())
@php($shownFiles=collect())
@foreach($data['blocks'] as $block)
@switch($block['type'])
@case('media')@php($item=$media[$block['text']])
@if($item->kind==='file')@unless($shownFiles->contains($item->id) || (!$private && !\App\MediaAccess::available($item)))<div class="file-list">@include('attachment',['m'=>$item])</div>@php($shownFiles->push($item->id))@endunless @break @endif @include('attachment',['m'=>$item]) @break
@case('gallery')
<div class="inline-photos">@foreach(explode(',',$block['text']) as $photo) @include('attachment',['m'=>$media[$photo]]) @endforeach</div>
@break
@case('heading')<h2{{$text ?? ''}}>{{$block['text']}}</h2>@break
@case('link')@php($videoId=\App\MediaUpload::youtubeId($block['text']))
@if($videoId)@unless($shownVideos->contains($videoId)) @include('youtube',['id'=>$videoId,'videoText'=>\App\MediaText::display($data,$p->locale,'yt_'.$videoId)]) @php($shownVideos->push($videoId)) @endunless @break @endif<a href="{{$block['text']}}" target="_blank" rel="noopener noreferrer">{{$block['text']}} ↗</a>@break
@case('list')<ol{{$text ?? ''}}>@foreach(explode("\n",$block['text']) as $line)<li>{{$line}}</li>@endforeach</ol>@break
@default<p class="story"{{$text ?? ''}}>{{$block['text']}}</p>
@endswitch
@endforeach
@if(isset($data['url']))<a href="{{$data['url']}}" target="_blank" rel="noopener noreferrer">{{__('Open Padlet')}} · {{__('Board :n', ['n' => $data['board']])}} ↗</a>@endif
@if(!$private && $p->kind==='news')<a class="external end-link" href="{{\App\Language::prefix(app()->getLocale()) ?: '/'}}#news">{{__('Browse :section', ['section' => __('News')])}} →</a>@endif
@if($related->count())<section class="related-activities stack"><h2>{{__('Related activities')}}</h2><div class="cards">@foreach($related as $item) @include('tile') @endforeach</div></section>@endif
@if($private)
<div class="panel stack">
@if($p->live)<a href="{{\App\Http\Controllers\PostController::url($p)}}" target="_blank" rel="noopener">{{__('View live page')}} ↗</a>@endif
@if(auth()->user()->admin||$rev->state!=='pending')<a href="/portal/posts/{{$p->id}}">{{__('Edit post')}}</a>@endif
@if(auth()->user()->admin)
<form class="stack" action="/portal/posts/{{$p->id}}/decision" method="post">@csrf<input type="hidden" name="version" value="{{$rev->id}}">
@if($rev->state==='pending')<label>{{__('Feedback for the author')}}<textarea name="feedback"></textarea></label>
<div class="row"><button class="soft" name="action" value="returned">{{__('Request changes')}}</button>
<button class="btn" name="action" value="published" data-confirm="{{__('Publish this version?')}}">{{__('Publish')}}</button></div>@endif
@if($p->live)<button name="action" value="withdrawn" data-confirm="{{__('Remove this post from the website?')}}">{{__('Move to draft')}}</button>@endif</form>
@elseif($rev->state==='draft')
<form method="post" action="/portal/posts/{{$p->id}}/submit">@csrf<input type="hidden" name="version" value="{{$rev->id}}"><button class="btn">{{__('Send for review')}}</button></form>
@endif
@if($media->count() && \App\Settings::permissions())<details><summary>{{__('Permission to publish (:count)', ['count' => $media->count()])}}</summary>@foreach($media as $m)<p>{{$m->name}} · {{__('record :record', ['record' => $m->permission ?: __('missing')])}} · {{$m->revoked_at?__('Revoked'):__(\App\MediaAccess::available($m)?'valid until :date':'expired :date', ['date' => $m->expires])}}</p>@endforeach</details>@endif
<h2>{{__('Revision history')}}</h2>
@foreach($history as $event)<details><summary>{{$event->created_at}} · {{$event->name}} · {{__(\App\Http\Controllers\PostController::STATES[$event->state] ?? $event->state)}}</summary>
<strong>{{$event->title}}</strong><p>{{$event->feedback}}</p>@foreach(json_decode($event->content)->blocks as $b)<p>{{$b->text}}</p>@endforeach</details>@endforeach
</div>@else</div></div>@endif</div>
@endsection
