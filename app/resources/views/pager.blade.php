@if($paginator->hasPages())<div class="row">
@if($paginator->previousPageUrl())<a href="{{$paginator->previousPageUrl()}}">← {{__('Previous')}}</a>@endif
{{__('Page :current of :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()])}}
@if($paginator->nextPageUrl())<a href="{{$paginator->nextPageUrl()}}">{{__('Next')}} →</a>@endif</div>@endif