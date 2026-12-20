@extends('layout', ['title' => __('Quick guide')])
@section('body')
<div class="reader stack guide">
<h1>{{__('Quick guide')}}</h1>
@if(auth()->user()->admin)
<section class="panel stack">
<h2>{{__('Review a submission')}}</h2>
<p>{{\App\Language::rich('In <strong>People</strong>, invite each teacher individually and add or remove their schools. Disable an account to block sign-in temporarily, or delete it when someone leaves.')}}</p>
<p>{{\App\Language::rich('Choose <strong>Review</strong> in the queue. Check the school, language, links, descriptions and captions.')}} @if(\App\Settings::permissions())
{{\App\Language::rich('Expand <strong>Permission to publish</strong> to check each file’s permission record and end date.')}}
@endif</p>
<p>{{\App\Language::rich('Explain what the author needs to change in a private note, then choose <strong>Request changes</strong>. Check the revised post before you choose <strong>Publish</strong>. If the email fails, contact the author through the school.')}}</p>
<p>{{\App\Language::rich('Sign out and open the published page to check the links and media. To take a post offline and cancel its review, choose <strong>Move to draft</strong> in All posts.')}}</p>
<p>{{\App\Language::rich('Set up email sending once in <strong>Settings</strong> and send yourself a test email. Invitations, sign-in codes and review decisions depend on it.')}}</p>
<div class="row"><a class="btn" href="/portal">{{__('Review queue')}}</a><a class="soft" href="/people">{{__('Manage access')}}</a><a class="soft" href="/portal/settings">{{__('Settings')}}</a></div>
</section>
@else
<section class="panel stack">
<h2>{{__('Share an activity')}}</h2>
<p>{{\App\Language::rich('Choose <strong>New post</strong>. Select your school and <strong>Activity</strong> before the first save. Add a title, category, duration and steps. Describe a way to adapt the activity.')}}</p>
<p>{{\App\Language::rich(\App\Settings::permissions() ? 'Use <strong>+ Photos, videos or files</strong> for approved materials. Each upload needs a short description, the reference of the school’s permission record (no names) and the date the permission ends. Keep consent forms, names and personal details out of posts and uploads.' : 'Use <strong>+ Photos, videos or files</strong> for approved materials. Each upload needs a short description. Keep consent forms, names and personal details out of posts and uploads.')}}</p>
<p>{{__('Enter descriptions and transcripts in English. Translate them in each language tab of the post.')}}</p>
<p>{{\App\Language::rich('Choose <strong>Save & preview</strong>. Check the reading order, links and media. Choose <strong>Send for review</strong>.')}}</p>
<p>{{\App\Language::rich('If the reviewer requests changes, open <strong>My posts</strong> and choose <strong>Edit</strong>. Read the private note, revise the post, preview and submit again. The previous published version stays online during review.')}}</p>
@if(\App\Language::many())
<p>{{\App\Language::rich('Write and save the English post first. Open <strong>+ Add language</strong> and choose a language. Submit each version for review separately.')}}</p>
@endif
<div class="row"><a class="btn" href="/portal/new">{{__('New post')}}</a><a class="soft" href="/portal">{{__('My posts')}}</a></div>
</section>
@endif
@if(\App\Settings::permissions())
<section class="panel stack">
<h2>{{__('When permission is withdrawn')}}</h2>
<p>{{\App\Language::rich('Find the file in the media library and open it. <strong>Used in</strong> lists the affected posts. The uploader or an administrator can choose <strong>Revoke permission</strong>.')}}</p>
<p>{{__('This permanently blocks the file and hides every publication using it. Check those addresses while signed out. Ask the school to follow up on copies shared elsewhere.')}}</p>
<div class="row"><a class="soft" href="/portal/library">{{__('Media library')}}</a></div>
</section>
@else
<section class="panel stack">
<h2>{{__('Taking a file off the website')}}</h2>
<p>{{\App\Language::rich('Find the file in the media library and open it. <strong>Used in</strong> lists the affected posts. The uploader or an administrator can choose <strong>Remove from website</strong>. This permanently blocks the file and hides every publication using it.')}}</p>
<div class="row"><a class="soft" href="/portal/library">{{__('Media library')}}</a></div>
</section>
@endif
@if(app()->environment('local', 'testing'))
<section class="panel stack">
<h2>{{__('School pilot exercise')}}</h2>
@if(auth()->user()->admin)
<p>{{__('Find the pilot activity for one school. Ask the author to add a seated option. When it returns, confirm the change and publish. Check that the private note stays hidden and only the author receives both emails. Record issues, assign a reviewer and repeat any failed steps before removing the pilot post.')}}</p>
@else
<p>{{__('Use sample text only. Create an activity called “Pilot” followed by your school\'s city and today\'s date. Describe a colour hunt and send it for review. After the return, add a seated option and resubmit. Check both decision emails and the published page. Report missing emails or unexpected access to your pilot coordinator.')}}</p>
@endif
</section>
@endif
</div>
@endsection
