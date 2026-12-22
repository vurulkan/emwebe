@php($title = $videoText['description'] ?? __('YouTube video'))
<figure class="video">
<button type="button" class="yt-play" data-youtube="{{$id}}" data-title="{{$title}}" aria-label="{{__('Play YouTube video · :title', ['title' => $title])}}"><span class="yt-circle" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><path d="M8 5.5v13l10.5-6.5z"/></svg></span><span class="yt-label" aria-hidden="true">{{__('Plays from YouTube')}}</span></button>
<figcaption><span lang="{{$videoText['description'] ? $videoText['descriptionLang'] : app()->getLocale()}}">{{$title}}</span><a target="_blank" rel="noopener noreferrer" href="https://www.youtube.com/watch?v={{$id}}">{{__('Watch on YouTube')}} ↗</a></figcaption>
@if(filled($videoText['transcript']))<details class="transcript"><summary>{{__('Transcript')}}</summary><p class="story" lang="{{$videoText['transcriptLang']}}">{{$videoText['transcript']}}</p></details>@endif
</figure>
