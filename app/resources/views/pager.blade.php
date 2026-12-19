@if($paginator->hasPages())<div class="row">
@if($paginator->previousPageUrl())<a href="{{$paginator->previousPageUrl()}}">← Previous</a>@endif
Page {{$paginator->currentPage()}} of {{$paginator->lastPage()}}
@if($paginator->nextPageUrl())<a href="{{$paginator->nextPageUrl()}}">Next →</a>@endif</div>@endif