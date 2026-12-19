@extends('layout',['title'=>'Maintenance register'])
@section('body')
<div class="stack">
<a href="/portal?all=1">Back to all posts</a>
<h1>Maintenance register</h1>
<form class="panel stack" method="post" action="/portal/maintenance/scan">@csrf
<p>Confirm the suggested roles and dates with your team. Record each completed check and set the next date for recurring work. Keep personal details and passwords out of notes.</p>
<p>Import local file, permission and translation issues. Check external links manually. Repeated scans reopen unresolved automatic checks.</p>
<div class="row"><button class="btn">Scan inventory</button><a class="soft" href="/portal/reports/inventory">Download inventory CSV</a></div>
</form>
@foreach($tasks as $task)
@php($previous=$checks->get($task->id,collect()))
@php($retry=(int)old('task')===$task->id)
<section class="panel stack" id="task-{{$task->id}}">
<h2 style="overflow-wrap:anywhere">{{$task->title}}</h2>
<p><strong>{{!$task->due ? 'Completed' : ($task->due < today()->toDateString() ? 'Overdue' : 'Due')}} {{$task->due}}</strong> &middot; {{$task->owner}}
@if($task->recurring) &middot; Recurring @endif
@if($previous->isNotEmpty()) &middot; Last checked {{substr($previous->first()->checked_at,0,10)}} @endif</p>
<details @if($retry) open @endif>
<summary class="soft">Edit plan or record a check</summary>
<form class="stack" action="/portal/maintenance/{{$task->id}}" method="post">@csrf
<input type="hidden" name="task" value="{{$task->id}}">
<input type="hidden" name="version" value="{{$retry ? old('version') : $task->version}}">
<div class="row">
<label>Responsible role<input name="owner" maxlength="100" required value="{{$retry ? old('owner') : $task->owner}}"></label>
<label>Next due date<input name="due" type="date" @required($task->recurring) value="{{$retry ? old('due') : $task->due}}"></label>
</div>
<p>To record a check, enter the outcome and a future date. @unless($task->recurring) Clear the date to close this task. @endunless</p>
<label>Outcome and follow-up<textarea name="notes" maxlength="1500">{{$retry ? old('notes') : ''}}</textarea></label>
<div class="row"><button class="soft" name="action" value="plan">Save plan only</button><button class="btn" name="action" value="complete">Record check</button></div>
</form>
</details>
@if($previous->isNotEmpty())
<details><summary class="soft">Check history ({{$previous->count()}})</summary>
@foreach($previous as $entry)
<p style="overflow-wrap:anywhere"><strong>{{$entry->checked_at}} &middot; {{$entry->owner}}</strong><br>{{$entry->notes}}<br>{{ $entry->next_due ? 'Next check '.$entry->next_due : 'Closed' }}</p>
@endforeach
</details>
@endif
</section>
@endforeach
{{$tasks->links('pager')}}
</div>
@endsection
