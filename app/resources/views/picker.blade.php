<section id="library" class="stack panel" @if($editing) hidden @endif>
<div class="row between"><h2>School collection</h2>
@if($editing)<button type="button" id="closeLibrary" class="soft">Back to post ↑</button>@endif</div>
<p>Only your school and reviewers can access unpublished files. Use permission references without names or other personal details.</p>
<details class="upload-area"><summary>+ Upload files or add YouTube</summary>
<form id="upload" class="stack">@csrf
<div class="media-tools">
<label>Photos, MP4 or documents<input type="file" multiple accept=".jpg,.jpeg,.png,.webp,.mp4,.pdf,.doc,.docx,.ppt,.pptx" id="files"></label>
<label>Or a YouTube link<input id="youtube" type="url" placeholder="https://youtu.be/…"></label>
</div>
<p>Up to {{config('media.max_kb')/1024}} MB per file · Photos up to 16 MP · H.264 MP4 with AAC · PDF, Word or PowerPoint</p>
<div class="media-tools">
<label>Permission reference<input required maxlength="200" name="permission" placeholder="School consent record ID"></label>
<label>Valid through<input type="date" name="expires" min="{{date('Y-m-d')}}" required></label>
</div>
<div class="stack" id="queue"></div>
<button class="btn" id="startUpload">Save to library</button>
</form></details>
<div class="media-tools">
<label>Search library<input type="search" id="findMedia" maxlength="150" placeholder="Filename or description"></label>
<label>Media type<select id="fileKind"><option value="">All media</option><option value="image">Photos</option><option value="video">Videos</option><option value="youtube">YouTube</option><option value="file">Documents</option></select></label>
</div>
<p role="status" id="mediaStatus"></p>
@if($editing)
<div class="row"><button id="insert" class="btn" disabled>Insert selected</button><button class="soft" id="groupPhotos" disabled>Insert as gallery</button><button class="soft" id="setCover" disabled>Use as cover</button></div>
@endif
<div id="collection"></div>
<div class="row"><button class="soft" id="older" aria-label="Previous page">←</button><span id="filePage"></span><button class="soft" id="newer" aria-label="Next page">→</button></div>
</section>