@extends('layout', ['title' => 'Quick guide'])
@section('body')
<article class="reader stack">
<h1>Quick guide</h1>
@if(auth()->user()->admin)
<section class="panel stack">
<h2>Review a submission</h2>
<p>In <strong>People</strong>, check the teacher?s school access. Invite each teacher individually and remove school access when their role changes.</p>
<p>Choose <strong>Review</strong> in the queue. Check the school, language, links, descriptions and captions. Expand <strong>Publication permissions</strong> to check each reference and expiry date.</p>
<p>To return the post, enter a specific private note and choose <strong>Request changes</strong>. Review the revised version before you choose <strong>Publish</strong>. If email fails, contact the author through the school.</p>
<p>Open the published address while signed out. Check the links and media. To take a post offline and cancel its review, choose <strong>Move to draft</strong> in All posts.</p>
<div class="row"><a class="btn" href="/portal">Review queue</a><a class="soft" href="/people">Manage access</a></div>
</section>
@else
<section class="panel stack">
<h2>Share an activity</h2>
<p>Choose <strong>New post</strong>. Select your school and <strong>Activity</strong> before the first save. Add a title, category, duration and steps. Describe a way to adapt the activity.</p>
<p>Use <strong>Add media</strong> for approved materials. Include a description, a permission reference without names and an expiry date. Keep consent forms, names and personal details out of posts and uploads.</p>
<p>Choose <strong>Save &amp; preview</strong>. Check the reading order, links and media. Choose <strong>Send for review</strong>.</p>
<p>If the reviewer requests changes, open <strong>My posts</strong> and choose <strong>Edit</strong>. Read the private note, revise the post, preview and submit again. The previous published version stays online during review.</p>
@if(config('app.turkish'))
<p>To add a Turkish translation, open your saved English post and choose <strong>TR</strong>. Submit each language separately.</p>
@endif
<div class="row"><a class="btn" href="/portal/new">New post</a><a class="soft" href="/portal">My posts</a></div>
</section>
@endif
<section class="panel stack">
<h2>When permission is withdrawn</h2>
<p>Find the file in the media library. Expand <strong>Used in</strong> to identify affected posts. The uploader or an administrator can open <strong>Permission</strong> and choose <strong>Revoke permission</strong>.</p>
<p>This permanently blocks the file and hides every publication using it. Check those addresses while signed out. Ask the school to follow up on copies shared elsewhere.</p>
<div class="row"><a class="soft" href="/portal/library">Media library</a></div>
</section>
@if(app()->environment('local', 'testing'))
<section class="panel stack">
<h2>School pilot exercise</h2>
@if(auth()->user()->admin)
<p>Find the pilot activity for one school. Ask the author to add a seated option. When it returns, confirm the change and publish. Check that the private note stays hidden and only the author receives both emails. Record issues, assign a reviewer and repeat any failed steps before removing the pilot post.</p>
@else
<p>Use sample text only. Create an activity called ?Pilot? followed by your school?s city and today?s date. Describe a colour hunt and send it for review. After the return, add a seated option and resubmit. Check both decision emails and the published page. Report missing emails or unexpected access to your pilot coordinator.</p>
@endif
</section>
@endif
</article>
@endsection
