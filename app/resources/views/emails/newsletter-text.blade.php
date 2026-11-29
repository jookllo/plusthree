@php
    $jobs = $sections['jobs'];
    $articles = $sections['articles'];
    $events = $sections['events'];
    $intro = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $newsletter->safeIntro()))));
    $body = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $newsletter->safeBody()))));
@endphp
PLUSTHREE
Where Africa's gems meet global work.

{{ $newsletter->preheader }}

@if ($isTest)
[TEST SEND — Jaribu preview, not the live list]
@endif

{{ $intro }}

@if ($newsletter->isDigest())
@if ($jobs->isNotEmpty())
OPEN ROLES
@foreach ($jobs as $job)
- {{ $job->title }}
  {{ $job->company->name }}@php($location = collect([$job->location_city, $job->location_country])->filter()->implode(', '))@if ($location !== '') | {{ $location }}@endif | {{ $job->employment_type->label() }}
  {{ route('jobs.show', $job->slug) }}
@endforeach
See every open role: {{ route('jobs.index') }}

@endif
@if ($articles->isNotEmpty())
FROM THE BLOG
@foreach ($articles as $article)
- {{ $article->title }}
  {{ \Illuminate\Support\Str::limit(trim(strip_tags((string) ($article->excerpt ?: $article->body))), 170) }}
  {{ route('blog.show', $article->slug) }}
@endforeach

@endif
@if ($events->isNotEmpty())
UPCOMING EVENTS
@foreach ($events as $event)
- {{ $event->title }}
  {{ $event->startsAtNairobi()->format('D j M Y, H:i') }}@if (filled($event->location)) | {{ $event->location }}@endif
  @if ($eventUrl = $event->safeUrl()){{ $eventUrl }}@endif
@endforeach

@endif
@else
{{ $body }}

@endif
Visit plusthree: {{ url('/') }}

--
You are receiving this because you subscribed at plusthree.io.
Unsubscribe: {{ $subscriber->unsubscribeUrl() }}
