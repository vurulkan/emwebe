@php($src=($private?'/media/':'/published-media/').$m->id)
@if(!\App\MediaAccess::available($m))
@if($private)<p class="notice">Permission unavailable · {{$m->name}}. Remove this attachment before submitting.</p>@endif
@elseif($m->kind==='image')
<button type="button" class="photo-link" aria-haspopup="dialog" aria-label="Enlarge photo · {{$m->description}}" data-photo-index="{{$photos->search($m->id)}}">
<img loading="{{($priority??false)?'eager':'lazy'}}"  src="{{$src}}" alt="{{$m->description}}">
<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M9 4H4v5m11-5h5v5M4 15v5h5m11-5v5h-5"/></svg></button>
@elseif($m->kind==='file')
<a download href="{{$src}}{{$private ? '' : '?post='.$p->id}}"><span>{{$m->name}} · {{strtoupper(pathinfo($m->name,PATHINFO_EXTENSION))}} · {{max(1,round($m->bytes/1024))}} KB ↓</span></a>
@else
<figure>
@if($m->kind==='youtube')
<button type="button" class="external" data-youtube="{{$m->youtube}}">Load YouTube player</button>
<a class="external" target="_blank" rel="noopener noreferrer" href="https://www.youtube.com/watch?v={{$m->youtube}}">Watch on YouTube ↗</a>
@else
<video class="attachment" style="width:100%" src="{{$src}}" controls playsinline preload="metadata" aria-label="{{$m->description}}"></video>
@endif
<figcaption>{{$m->description}}</figcaption>
<details><summary>Transcript</summary><p class="story">{{$m->transcript}}</p></details></figure>
@endif
