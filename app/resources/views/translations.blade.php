@extends('layout', ['title' => __('Translations')])
@section('body')
@php($admin = auth()->user()->admin)
@php($name = \App\Language::name($language))
<div class="stack">
<div><h1>{{__('Translations')}}</h1>
<p class="hint">{{__('Menus, buttons, messages and emails of the website and the portal. A text without a translation appears in English. Posts are translated in the post editor.')}}</p>
@unless($admin)<p class="hint">{{__('Your changes are sent to an administrator for approval.')}}</p>@endunless</div>

<section class="panel stack" aria-labelledby="summary-title">
<h2 id="summary-title">{{__('Progress')}}</h2>
<div style="overflow-x:auto"><table>
<thead><tr><th scope="col">{{__('Language')}}</th>@foreach(\App\Dictionary::STATUSES as $label)<th scope="col">{{__($label)}}</th>@endforeach</tr></thead>
<tbody>@foreach($summaries as $code => $counts)<tr><th scope="row"><a href="/portal/translations?lang={{$code}}" lang="{{$code}}" @if($code === $language)aria-current="page"@endif>{{\App\Language::name($code)}}</a></th>@foreach(array_keys(\App\Dictionary::STATUSES) as $status)<td>{{$counts[$status]}}</td>@endforeach</tr>@endforeach</tbody>
</table></div>
</section>

<section class="panel stack" aria-labelledby="csv-title">
<h2 id="csv-title">{{__('Work in a spreadsheet')}}</h2>
<p>{{__('Download the CSV file for :language. In Excel or another spreadsheet, enter your translations in the Translation column. Leave the English column unchanged. Save as CSV UTF-8, then upload the file.', ['language' => $name])}}</p>
<div class="row align-end">
<a class="soft" href="/portal/translations/csv?lang={{$language}}">{{__('Download :language CSV', ['language' => $name])}}</a>
<form class="row align-end" method="post" action="/portal/translations/csv" enctype="multipart/form-data">@csrf<input type="hidden" name="lang" value="{{$language}}">
<label>{{__('CSV file')}}<input type="file" name="file" accept=".csv,text/csv" required></label>
<button class="btn">{{__('Upload :language CSV', ['language' => $name])}}</button></form>
</div>
@if(session('importProblems'))<div class="notice error" role="alert"><p>{{__('These rows were skipped:')}}</p>@foreach(session('importProblems') as $problem)<p>{{$problem}}</p>@endforeach</div>@endif
@if(session('importUnknown'))<p class="hint">{{__('Skipped rows with no matching English text: :count. The source text may have changed. Download a new file.', ['count' => session('importUnknown')])}}</p>@endif
</section>

<form class="panel row align-end" role="search" aria-label="{{__('Filter texts')}}"><input type="hidden" name="lang" value="{{$language}}">
<label>{{__('Show')}}<select name="show">
<option value="todo" @selected($show === 'todo')>{{__('To do')}}</option>
@foreach(\App\Dictionary::STATUSES as $status => $label)<option value="{{$status}}" @selected($show === $status)>{{__($label)}}</option>@endforeach
<option value="all" @selected($show === 'all')>{{__('All texts')}}</option></select></label>
<label>{{__('Search')}}<input type="search" name="q" value="{{request('q')}}"></label>
<button class="soft">{{__('Filter')}}</button></form>

@if($entries->isEmpty())
<p class="panel">{{__('Nothing to do here. Choose All texts to see every text.')}}</p>
@else
<form class="stack" method="post" action="/portal/translations">@csrf<input type="hidden" name="lang" value="{{$language}}">
<p class="hint" role="status">{{__($entries->total() === 1 ? ':count text' : ':count texts', ['count' => $entries->total()])}}</p>
<ol class="stack translation-list">
@foreach($entries as $entry)
@php($hash = $entry['hash'])
<li class="panel stack">
<div class="chips"><span class="chip {{['missing' => 'bad', 'draft' => 'warn', 'suggested' => 'warn', 'reviewed' => 'ok'][$entry['status']]}}">{{__(\App\Dictionary::STATUSES[$entry['status']])}}</span><span class="hint">{{collect(explode(', ', $entry['where']))->map(fn ($place) => __($place))->join(', ')}}</span></div>
<p lang="en" id="en-{{$hash}}" style="white-space:pre-line"><strong>{{$entry['english']}}</strong></p>
<label class="sr" for="t-{{$hash}}">{{__('Translation into :language', ['language' => $name])}}</label>
<textarea id="t-{{$hash}}" name="texts[{{$hash}}]" lang="{{$language}}" rows="{{min(6, 1 + intdiv(mb_strlen($entry['english']), 70))}}" aria-describedby="en-{{$hash}}">{{old("texts.$hash", $admin ? $entry['text'] : ($entry['suggestion'] ?? $entry['text']))}}</textarea>
@error("texts.$hash")<p class="notice error">{{$message}}</p>@enderror
@if($entry['status'] === 'draft')<label class="choice"><input type="checkbox" name="checked[{{$hash}}]" value="1">{{__('Reviewed and correct as written')}}</label>@endif
@if($entry['suggestion'] !== null)
@if($admin)
<div class="stack"><p class="hint">{{__('Suggested translation:')}}</p><p lang="{{$language}}" style="white-space:pre-line">{{$entry['suggestion']}}</p>
<div class="row"><button class="soft" formaction="/portal/translations/approve" name="hashes[]" value="{{$hash}}">{{__('Approve')}}</button>
<button class="soft danger" formaction="/portal/translations/reject" name="hashes[]" value="{{$hash}}">{{__('Reject')}}</button></div></div>
@else
<p class="hint">{{__('Waiting for administrator approval.')}}</p>
@endif
@endif
</li>
@endforeach
</ol>
@include('pager', ['paginator' => $entries])
<div class="row sticky-actions"><button class="btn">{{__($admin ? 'Save translations' : 'Send for approval')}}</button>
@if($admin && $entries->contains(fn ($entry) => $entry['suggestion'] !== null))
@foreach($entries as $entry)@if($entry['suggestion'] !== null)<input type="hidden" name="hashes[]" value="{{$entry['hash']}}" form="approveAll">@endif @endforeach
<button class="soft" form="approveAll">{{__('Approve all suggestions shown')}}</button>
@endif</div>
</form>
@if($admin)<form id="approveAll" method="post" action="/portal/translations/approve">@csrf<input type="hidden" name="lang" value="{{$language}}"></form>@endif
@endif
</div>
@endsection
