@php($permissions=\App\Settings::permissions())
<script>window.mediaPermissions=@js($permissions);</script>
@php($consentHelp='The reference of the school’s signed permission to publish this material, for example TUK-2026-014. Do not enter names.')
@if($editing)<dialog id="library" class="library-dialog" aria-labelledby="libraryTitle">@else<section id="library" class="stack">@endif
@if($editing)
<div class="dialog-head"><h2 id="libraryTitle">Add media</h2><button type="button" id="closeLibrary" class="icon-btn" aria-label="Close">×</button></div>
@endif
<div class="media-toolbar @unless($editing) panel @endunless">
@unless($editing)<label>School<select id="librarySchool">@foreach($schools as $school)<option value="{{$school->id}}">{{$school->city}} · {{$school->name}}</option>@endforeach</select></label>@endunless
<label>Search<input type="search" id="findMedia" maxlength="150" placeholder="File name or description"></label>
<label>Type<select id="fileKind"><option value="">All media</option><option value="image">Photos</option><option value="video">Videos</option><option value="youtube">YouTube</option><option value="file">Documents</option></select></label>
<button type="button" class="btn" id="openUpload">+ Upload</button>
</div>
<p role="status" id="mediaStatus" class="hint"></p>
<div id="collection" class="media-grid"></div>
<div class="row pager-row"><button type="button" class="soft" id="older" aria-label="Previous page">←</button><span id="filePage"></span><button type="button" class="soft" id="newer" aria-label="Next page">→</button></div>
@if($editing)
<div class="dialog-foot"><span id="selectionCount" role="status">Select one or more items.</span>
<button type="button" class="soft" id="setCover" disabled>Use as cover</button>
<button type="button" class="soft" id="groupPhotos" disabled>Insert as gallery</button>
<button type="button" id="insert" class="btn" disabled>Insert</button></div>
@endif
@if($editing)</dialog>@else</section>@endif

<dialog id="uploadDialog" class="upload-dialog" aria-labelledby="uploadTitle">
<form id="upload" class="stack">@csrf
<div class="dialog-head"><h2 id="uploadTitle">Upload media</h2><button type="button" class="icon-btn" data-close aria-label="Close">×</button></div>
<div class="stack upload-body">
<p class="hint">Files are private to your school and the reviewers until a post using them is published.</p>
<label>Photos, videos or documents<input type="file" multiple accept=".jpg,.jpeg,.png,.webp,.mp4,.pdf,.doc,.docx,.ppt,.pptx" id="files"></label>
<p class="hint">Up to {{config('media.max_kb')/1024}} MB per file · photos up to 16 MP · MP4 (H.264 + AAC) · PDF, Word or PowerPoint</p>
@if($permissions)
<fieldset class="consent stack"><legend>Permission to publish</legend>
<p class="hint">Every photo, video or document needs the school’s written permission before it can appear on the website. When this date passes or the permission is revoked, the file disappears from the website automatically.</p>
<div class="field-grid">
<label>Permission record<input required maxlength="200" name="permission" placeholder="e.g. TUK-2026-014" aria-describedby="consentHelp"></label>
<label>Permission valid until<input type="date" name="expires" min="{{date('Y-m-d')}}" required></label>
</div>
<p class="hint" id="consentHelp">{{$consentHelp}}</p>
</fieldset>
@endif
<details class="youtube-option"><summary>Add a YouTube video instead</summary>
<label>YouTube link<input id="youtube" type="url" placeholder="https://youtu.be/…"></label>
<p class="hint">Shows a YouTube player in the post. You will be asked for a transcript.</p></details>
<div class="stack" id="queue"></div>
</div>
<div class="dialog-foot"><span></span><button type="button" class="soft" data-close>Cancel</button><button class="btn" id="startUpload">Upload</button></div>
</form></dialog>

<dialog id="mediaDetail" class="detail-dialog" aria-labelledby="detailTitle">
<div class="dialog-head"><h2 id="detailTitle"></h2><button type="button" class="icon-btn" data-close aria-label="Close">×</button></div>
<div id="detailBody" class="detail-body"></div>
<div class="dialog-foot" id="detailActions"></div>
</dialog>
