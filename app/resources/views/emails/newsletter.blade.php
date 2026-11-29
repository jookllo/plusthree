@php
    $jobs = $sections['jobs'];
    $articles = $sections['articles'];
    $events = $sections['events'];
    $hasSections = $jobs->isNotEmpty() || $articles->isNotEmpty() || $events->isNotEmpty();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $newsletter->subject }}</title>
</head>
<body style="margin:0;padding:0;background:#FBF7F0;">
<span style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">{{ $newsletter->preheader }}</span>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FBF7F0;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#fffefa;border:1px solid #d9d9d3;">
                <tr>
                    <td style="height:5px;background:#23305C;font-size:0;line-height:0;">&nbsp;</td>
                </tr>
                <tr>
                    <td style="padding:26px 32px 18px;">
                        <a href="{{ url('/') }}" style="text-decoration:none;">
                            <img src="{{ config('newsletter.logo_url') }}" width="190" alt="Plusthree" style="display:block;width:190px;max-width:100%;height:auto;border:0;">
                        </a>
                        <p style="margin:10px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:10px;letter-spacing:1.6px;color:#626775;text-transform:uppercase;">Where Africa’s gems meet global work.</p>
                    </td>
                </tr>

                @if ($isTest)
                    <tr>
                        <td style="padding:0 32px;">
                            <p style="margin:0 0 18px;padding:10px 12px;background:#FBF7F0;border-left:4px solid #F2B632;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.5;color:#626775;">
                                <strong style="color:#23305C;">Test send.</strong> This is the Jaribu preview, not the live list.
                            </p>
                        </td>
                    </tr>
                @endif

                <tr>
                    <td style="padding:0 32px 8px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.7;color:#23305C;">
                        @if (trim((string) $newsletter->intro) !== '')
                            {!! $newsletter->safeIntro() !!}
                        @endif
                    </td>
                </tr>

                @if ($newsletter->isDigest())
                    @if ($jobs->isNotEmpty())
                        <tr>
                            <td style="padding:18px 32px 0;">
                                <h2 style="margin:0 0 4px;padding-bottom:10px;border-bottom:2px solid #23305C;font-family:Arial,Helvetica,sans-serif;font-size:19px;line-height:1.3;letter-spacing:-.3px;color:#23305C;">Open roles</h2>
                            </td>
                        </tr>
                        @foreach ($jobs as $job)
                            <tr>
                                <td style="padding:16px 32px 0;font-family:Arial,Helvetica,sans-serif;">
                                    <a href="{{ route('jobs.show', $job->slug) }}" style="font-size:17px;line-height:1.35;font-weight:bold;color:#B3261E;text-decoration:none;">{{ $job->title }}</a>
                                    <p style="margin:5px 0 0;font-size:13px;line-height:1.5;color:#626775;">
                                        {{ $job->company->name }}
                                        @php($location = collect([$job->location_city, $job->location_country])->filter()->implode(', '))
                                        @if ($location !== '')<span style="color:#b3b3ad;">&middot;</span> {{ $location }}@endif
                                        <span style="color:#b3b3ad;">&middot;</span> {{ $job->employment_type->label() }}
                                    </p>
                                </td>
                            </tr>
                        @endforeach
                        <tr>
                            <td style="padding:14px 32px 0;">
                                <a href="{{ route('jobs.index') }}" style="font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:bold;color:#1F8A70;text-decoration:none;">See every open role &rarr;</a>
                            </td>
                        </tr>
                    @endif

                    @if ($articles->isNotEmpty())
                        <tr>
                            <td style="padding:28px 32px 0;">
                                <h2 style="margin:0 0 4px;padding-bottom:10px;border-bottom:2px solid #23305C;font-family:Arial,Helvetica,sans-serif;font-size:19px;line-height:1.3;letter-spacing:-.3px;color:#23305C;">From the blog</h2>
                            </td>
                        </tr>
                        @foreach ($articles as $article)
                            <tr>
                                <td style="padding:16px 32px 0;font-family:Arial,Helvetica,sans-serif;">
                                    <a href="{{ route('blog.show', $article->slug) }}" style="font-size:17px;line-height:1.35;font-weight:bold;color:#23305C;text-decoration:none;">{{ $article->title }}</a>
                                    <p style="margin:5px 0 0;font-size:13px;line-height:1.55;color:#626775;">
                                        {{ \Illuminate\Support\Str::limit(trim(strip_tags((string) ($article->excerpt ?: $article->body))), 170) }}
                                    </p>
                                </td>
                            </tr>
                        @endforeach
                    @endif

                    @if ($events->isNotEmpty())
                        <tr>
                            <td style="padding:28px 32px 0;">
                                <h2 style="margin:0 0 4px;padding-bottom:10px;border-bottom:2px solid #23305C;font-family:Arial,Helvetica,sans-serif;font-size:19px;line-height:1.3;letter-spacing:-.3px;color:#23305C;">Upcoming events</h2>
                            </td>
                        </tr>
                        @foreach ($events as $event)
                            <tr>
                                <td style="padding:16px 32px 0;font-family:Arial,Helvetica,sans-serif;">
                                    @php($eventUrl = $event->safeUrl())
                                    @if ($eventUrl)
                                        <a href="{{ $eventUrl }}" style="font-size:16px;line-height:1.35;font-weight:bold;color:#23305C;text-decoration:none;">{{ $event->title }}</a>
                                    @else
                                        <span style="font-size:16px;line-height:1.35;font-weight:bold;color:#23305C;">{{ $event->title }}</span>
                                    @endif
                                    <p style="margin:5px 0 0;font-size:13px;line-height:1.5;color:#626775;">
                                        {{ $event->startsAtNairobi()->format('D j M Y, H:i') }}
                                        @if (filled($event->location))<span style="color:#b3b3ad;">&middot;</span> {{ $event->location }}@endif
                                    </p>
                                </td>
                            </tr>
                        @endforeach
                    @endif

                    @unless ($hasSections)
                        <tr>
                            <td style="padding:22px 32px 0;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.7;color:#626775;">
                                Nothing new to round up this week. Browse every open opportunity at <a href="{{ route('jobs.index') }}" style="color:#B3261E;">plusthree.io/jobs</a>.
                            </td>
                        </tr>
                    @endunless
                @else
                    <tr>
                        <td style="padding:8px 32px 0;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.7;color:#23305C;">
                            {!! $newsletter->safeBody() !!}
                        </td>
                    </tr>
                @endif

                <tr>
                    <td style="padding:30px 32px 0;">
                        <a href="{{ url('/') }}" style="display:inline-block;padding:11px 18px;background:#23305C;color:#fffefa;font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:bold;text-decoration:none;">Visit plusthree</a>
                    </td>
                </tr>

                <tr>
                    <td style="padding:26px 32px 30px;border-top:1px solid #d9d9d3;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.7;color:#626775;">
                        <strong style="color:#23305C;font-size:14px;">plusthree</strong><br>
                        Where Africa’s gems meet global work.<br>
                        You are receiving this because you subscribed at <a href="{{ url('/') }}" style="color:#B3261E;">plusthree.io</a>.<br>
                        <a href="{{ $subscriber->unsubscribeUrl() }}" style="color:#626775;text-decoration:underline;">Unsubscribe</a>
                        &middot; <a href="{{ url('/') }}" style="color:#626775;text-decoration:underline;">plusthree.io</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
