@php($permissions=\App\Settings::permissions())
@php($mediaLanguages = collect(\App\Language::enabled())->mapWithKeys(fn($code) => [$code => \App\Language::name($code)]))
<script>window.mediaPermissions=@js($permissions);window.mediaLanguages=@js($mediaLanguages);</script>
@php($consentHelp=__('The reference of the school’s signed permission to publish this material, for example TUK-2026-014. Do not enter names.'))
@if($editing)<dialog id="library" class="library-dialog" aria-labelledby="libraryTitle">@else<section id="library" class="stack">@endif
@if($editing)
<div class="dialog-head"><h2 id="libraryTitle">{{__('Add media')}}</h2><button type="button" id="closeLibrary" class="icon-btn" aria-label="{{__('Close')}}">×</button></div>
@endif
<div class="media-toolbar @unless($editing) panel @endunless">
@unless($editing)<label>{{__('School')}}<select id="librarySchool">@foreach($schools as $school)<option value="{{$school->id}}">{{$school->city}} · {{$school->name}}</option>@endforeach</select></label>@endunless
<label>{{__('Search')}}<input type="search" id="findMedia" maxlength="150" placeholder="{{__('File name or description')}}"></label>
<label>{{__('Type')}}<select id="fileKind"><option value="">{{__('All media')}}</option><option value="image">{{__('Photos')}}</option><option value="video">{{__('Videos')}}</option><option value="file">{{__('Documents')}}</option></select></label>
<button type="button" class="btn" id="openUpload">+ {{__('Upload')}}</button>
</div>
<p role="status" id="mediaStatus" class="hint"></p>
<div id="collection" class="media-grid"></div>
<div class="row pager-row"><button type="button" class="soft" id="older" aria-label="{{__('Previous page')}}">←</button><span id="filePage"></span><button type="button" class="soft" id="newer" aria-label="{{__('Next page')}}">→</button></div>
@if($editing)
<div class="dialog-foot"><span id="selectionCount" role="status">{{__('Select one or more items.')}}</span>
<button type="button" class="soft" id="setCover" disabled>{{__('Use as cover')}}</button>
<button type="button" class="soft" id="groupPhotos" disabled>{{__('Insert as gallery')}}</button>
<button type="button" id="insert" class="btn" disabled>{{__('Insert')}}</button></div>
@endif
@if($editing)</dialog>@else</section>@endif

<dialog id="uploadDialog" class="upload-dialog" aria-labelledby="uploadTitle">
<form id="upload" class="stack">@csrf
<div class="dialog-head"><h2 id="uploadTitle">{{__('Upload media')}}</h2><button type="button" class="icon-btn" data-close aria-label="{{__('Close')}}">×</button></div>
<div class="stack upload-body">
<p class="hint">{{__('Files are private to your school and the reviewers until a post using them is published. To show a YouTube video, add its address as a Link block in the post.')}}</p>
<label>{{__('Photos, videos or documents')}}<input type="file" multiple accept=".jpg,.jpeg,.png,.webp,.mp4,.pdf,.doc,.docx,.ppt,.pptx" id="files"></label>
<p class="hint">{{__('Up to :size MB per file · photos up to 16 MP · MP4 (H.264 + AAC) · PDF, Word or PowerPoint', ['size' => config('media.max_kb')/1024])}}</p>
@if($permissions)
<fieldset class="consent stack"><legend>{{__('Permission to publish')}}</legend>
<p class="hint">{{__('You need written permission from the school to publish each photo, video or document. If permission expires or is revoked, the site automatically hides the file and all posts that use it.')}}</p>
<div class="field-grid">
<label>{{__('Permission record')}}<input required maxlength="200" name="permission" placeholder="{{__('e.g. :example', ['example' => 'TUK-2026-014'])}}" aria-describedby="consentHelp"></label>
<label>{{__('Permission valid until')}}<input type="date" name="expires" min="{{date('Y-m-d')}}" required></label>
</div>
<p class="hint" id="consentHelp">{{$consentHelp}}</p>
</fieldset>
@endif
<p class="hint">{{__('English is required. You can add translations now or later in the media library.')}}</p>
<div class="stack" id="queue"></div>
</div>
<div class="dialog-foot"><span></span><button type="button" class="soft" data-close>{{__('Cancel')}}</button><button class="btn" id="startUpload">{{__('Upload')}}</button></div>
</form></dialog>

<dialog id="mediaDetail" class="detail-dialog" aria-labelledby="detailTitle">
<div class="dialog-head"><h2 id="detailTitle"></h2><button type="button" class="icon-btn" data-close aria-label="{{__('Close')}}">×</button></div>
<div id="detailBody" class="detail-body"></div>
<div class="dialog-foot" id="detailActions"></div>
</dialog>
