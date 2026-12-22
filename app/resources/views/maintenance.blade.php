@extends('layout',['title'=>__('Reports and maintenance')])
@section('body')
<div class="stack">
<h1>{{__('Reports and maintenance')}}</h1>
<section class="panel stack" id="reports" aria-labelledby="reports-title">
<h2 id="reports-title">{{__('Reports')}}</h2>
<form class="stack" action="/portal/reports/usage">
<p>{{__('The monthly report includes repeat visits by guests. For each other platform, it shows the latest total recorded by the end of the selected month.')}} <a href="#platforms">{{__('Other platforms')}}</a></p>
<div class="row align-end">
<label>{{__('Month')}}<input type="month" required name="month" value="{{old('month',today()->format('Y-m'))}}"></label>
<button class="btn">{{__('Download usage CSV')}}</button>
</div>
</form>
<p>{{__('The inventory lists every post with its permissions and local files.')}}</p>
<div class="row"><a class="soft" href="/portal/reports/inventory">{{__('Download inventory CSV')}}</a></div>
</section>
<h2>{{__('Maintenance register')}}</h2>
<form class="panel stack" method="post" action="/portal/maintenance/scan">@csrf
<p>{{__('Confirm the suggested roles and dates with your team. Record each completed check and set the next date for recurring work. Keep personal details and passwords out of notes.')}}</p>
<p>{{__('Import issues with local files, permissions, ordering and translations. The monthly scan also checks Padlet, YouTube and other links online. If a problem persists, the next scan reopens its task.')}}</p>
<div class="row"><button class="btn">{{__('Scan inventory')}}</button></div>
</form>
<section class="panel stack" id="platforms" aria-labelledby="platforms-title">
<h2 id="platforms-title">{{__('Other platforms')}}</h2>
<p>{{__('For each platform, enter the verified total views or downloads up to the end of the month. Indicate how many were also counted on this site or another platform. The report shows the latest total for each platform separately.')}}</p>
<form class="stack" method="post" action="/portal/maintenance/platforms">@csrf
<div class="row">
<label>{{__('Platform')}}<input name="platform" maxlength="100" required list="platform-names" value="{{old('platform')}}"></label>
<label>{{__('Month')}}<input type="month" name="month" required max="{{today()->format('Y-m')}}" value="{{old('month',today()->format('Y-m'))}}"></label>
<label>{{__('Total views or downloads to date')}}<input type="number" name="events" min="0" required value="{{old('events')}}"></label>
<label>{{__('Also counted elsewhere')}}<input type="number" name="duplicates" min="0" required value="{{old('duplicates',0)}}"></label>
</div>
<label>{{__('Data source and date')}}<input name="source" maxlength="500" required value="{{old('source')}}"></label>
<p>{{__('For example the platform’s statistics page and the date you read it. Keep personal details out.')}}</p>
<datalist id="platform-names">@foreach($platforms->pluck('platform')->unique() as $name)<option value="{{$name}}">@endforeach</datalist>
<div class="row"><button class="btn">{{__('Save platform total')}}</button></div>
</form>
@if($platforms->isNotEmpty())
<div style="overflow-x:auto"><table>
<caption class="sr">{{__('Recent platform totals')}}</caption>
<thead><tr><th scope="col">{{__('Month')}}</th><th scope="col">{{__('Platform')}}</th><th scope="col">{{__('Events')}}</th><th scope="col">{{__('Overlaps')}}</th><th scope="col">{{__('Source')}}</th></tr></thead>
<tbody>@foreach($platforms as $row)<tr><td>{{$row->month}}</td><td>{{$row->platform}}</td><td>{{$row->events}}</td><td>{{$row->duplicates}}</td><td style="overflow-wrap:anywhere">{{$row->source}}</td></tr>@endforeach</tbody>
</table></div>
@endif
</section>
@foreach($tasks as $task)
@php($previous=$checks->get($task->id,collect()))
@php($retry=(int)old('task')===$task->id)
<section class="panel stack" id="task-{{$task->id}}">
<h2 style="overflow-wrap:anywhere">{{$task->title}}</h2>
<p><strong>{{__(!$task->due ? 'Completed' : ($task->due < today()->toDateString() ? 'Overdue :date' : 'Due :date'), ['date' => $task->due])}}</strong> &middot; {{$task->owner}}
@if($task->recurring) &middot; {{__('Recurring')}} @endif
@if($previous->isNotEmpty()) &middot; {{__('Last checked :date', ['date' => substr($previous->first()->checked_at,0,10)])}} @endif</p>
<details @if($retry) open @endif>
<summary class="soft">{{__('Edit plan or record a check')}}</summary>
<form class="stack" action="/portal/maintenance/{{$task->id}}" method="post">@csrf
<input type="hidden" name="task" value="{{$task->id}}">
<input type="hidden" name="version" value="{{$retry ? old('version') : $task->version}}">
<div class="row">
<label>{{__('Responsible role')}}<input name="owner" maxlength="100" required value="{{$retry ? old('owner') : $task->owner}}"></label>
<label>{{__('Next due date')}}<input name="due" type="date" @required($task->recurring) value="{{$retry ? old('due') : $task->due}}"></label>
</div>
<p>{{__('To record a check, enter the outcome and a future date.')}} @unless($task->recurring) {{__('Clear the date to close this task.')}} @endunless</p>
<label>{{__('Outcome and follow-up')}}<textarea name="notes" maxlength="1500">{{$retry ? old('notes') : ''}}</textarea></label>
<div class="row"><button class="soft" name="action" value="plan">{{__('Save plan only')}}</button><button class="btn" name="action" value="complete">{{__('Record check')}}</button></div>
</form>
</details>
@if($previous->isNotEmpty())
<details><summary class="soft">{{__('Check history (:count)', ['count' => $previous->count()])}}</summary>
@foreach($previous as $entry)
<p style="overflow-wrap:anywhere"><strong>{{$entry->checked_at}} &middot; {{$entry->owner}}</strong><br>{{$entry->notes}}<br>{{ $entry->next_due ? __('Next check :date', ['date' => $entry->next_due]) : __('Closed') }}</p>
@endforeach
</details>
@endif
</section>
@endforeach
{{$tasks->links('pager')}}
</div>
@endsection
