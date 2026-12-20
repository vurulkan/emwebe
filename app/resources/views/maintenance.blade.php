@extends('layout',['title'=>'Reports and maintenance'])
@section('body')
<div class="stack">
<h1>Reports and maintenance</h1>
<section class="panel stack" id="reports" aria-labelledby="reports-title">
<h2 id="reports-title">Reports</h2>
<form class="stack" action="/portal/reports/usage">
<p>The usage report counts website visits for a month. Guest requests include repeat visits. Other platforms use the latest totals recorded under <a href="#platforms">Other platforms</a> up to that month.</p>
<div class="row align-end">
<label>Month<input type="month" required name="month" value="{{old('month',today()->format('Y-m'))}}"></label>
<button class="btn">Download usage CSV</button>
</div>
</form>
<p>The inventory lists every post with its permissions and local files.</p>
<div class="row"><a class="soft" href="/portal/reports/inventory">Download inventory CSV</a></div>
</section>
<h2>Maintenance register</h2>
<form class="panel stack" method="post" action="/portal/maintenance/scan">@csrf
<p>Confirm the suggested roles and dates with your team. Record each completed check and set the next date for recurring work. Keep personal details and passwords out of notes.</p>
<p>Import local file, permission, sequence and translation issues. The monthly scheduled scan also checks Padlet, YouTube and link blocks online. Repeated scans reopen unresolved automatic checks.</p>
<div class="row"><button class="btn">Scan inventory</button></div>
</form>
<section class="panel stack" id="platforms" aria-labelledby="platforms-title">
<h2 id="platforms-title">Other platforms</h2>
<p>Record each platform’s verified cumulative views or downloads through the end of a month, and how many of them also appear in the website or another platform. The usage report lists each platform separately and uses its latest total.</p>
<form class="stack" method="post" action="/portal/maintenance/platforms">@csrf
<div class="row">
<label>Platform<input name="platform" maxlength="100" required list="platform-names" value="{{old('platform')}}"></label>
<label>Month<input type="month" name="month" required max="{{today()->format('Y-m')}}" value="{{old('month',today()->format('Y-m'))}}"></label>
<label>Cumulative events<input type="number" name="events" min="0" required value="{{old('events')}}"></label>
<label>Overlapping events<input type="number" name="duplicates" min="0" required value="{{old('duplicates',0)}}"></label>
</div>
<label>Source and date of the figure<input name="source" maxlength="500" required value="{{old('source')}}"></label>
<p>For example the platform’s statistics page and the date you read it. Keep personal details out.</p>
<datalist id="platform-names">@foreach($platforms->pluck('platform')->unique() as $name)<option value="{{$name}}">@endforeach</datalist>
<div class="row"><button class="btn">Save platform total</button></div>
</form>
@if($platforms->isNotEmpty())
<div style="overflow-x:auto"><table>
<caption class="sr">Recent platform totals</caption>
<thead><tr><th scope="col">Month</th><th scope="col">Platform</th><th scope="col">Events</th><th scope="col">Overlaps</th><th scope="col">Source</th></tr></thead>
<tbody>@foreach($platforms as $row)<tr><td>{{$row->month}}</td><td>{{$row->platform}}</td><td>{{$row->events}}</td><td>{{$row->duplicates}}</td><td style="overflow-wrap:anywhere">{{$row->source}}</td></tr>@endforeach</tbody>
</table></div>
@endif
</section>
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
