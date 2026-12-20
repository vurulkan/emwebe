@php($src=($private?'/media/':'/published-media/').$m->id)
@if(!\App\MediaAccess::available($m))
@if($private)<p class="notice">{{__('Permission unavailable · :name. Remove this attachment before submitting.', ['name' => $m->name])}}</p>@endif
@elseif($m->kind==='image')
<button type="button" class="photo-link" aria-haspopup="dialog" aria-label="{{__('Enlarge photo · :description', ['description' => $m->description])}}" data-photo-index="{{$photos->search($m->id)}}">
<img loading="{{($priority??false)?'eager':'lazy'}}"  src="{{$src}}" alt="{{$m->description}}">
<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M9 4H4v5m11-5h5v5M4 15v5h5m11-5v5h-5"/></svg></button>
@elseif($m->kind==='file')
<a download href="{{$src}}{{$private ? '' : '?post='.$p->id}}"><span>{{$m->name}} · {{strtoupper(pathinfo($m->name,PATHINFO_EXTENSION))}} · {{max(1,round($m->bytes/1024))}} KB ↓</span></a>
@elseif($m->kind==='youtube')
@include('youtube',['id'=>$m->youtube,'title'=>$m->description ?: __('YouTube video')])
@else
<figure class="video">
<video class="attachment" src="{{$src}}" controls playsinline preload="metadata" aria-label="{{$m->description}}"></video>
@if($m->description)<figcaption><span>{{$m->description}}</span></figcaption>@endif
@if(trim((string) $m->transcript)!=='')<details class="transcript"><summary>{{__('Transcript')}}</summary><p class="story">{{$m->transcript}}</p></details>@endif
</figure>
@endif
