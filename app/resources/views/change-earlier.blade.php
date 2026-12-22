@if($change && $change[1] !== null && $change[1] !== '')<details class="earlier"><summary lang="{{app()->getLocale()}}">{{__('Earlier English')}}</summary><del>{{$change[1]}}</del></details>@endif
