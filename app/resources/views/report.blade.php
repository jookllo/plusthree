@extends('layouts.site')

@section('title', 'Reporting — Plusthree')
@section('meta-description', 'The areas Plusthree measures and the indicators its public reports will cover, from access and engagement to financial sustainability and talent intelligence.')
@section('robots', 'noindex, follow')

@section('content')
    <section class="page-band">
        <div class="wrap">
            <p class="band-kicker">Accountability</p>
            <h1>Reporting</h1>
            <p class="band-lede">What we measure, and what the first public report will cover.</p>
        </div>
    </section>

    <div class="wrap listing-page report-page">
        <div class="prose">
            <p>Plusthree aims to be clear about what it does and what it achieves. This page sets out the areas we measure and the indicators we intend to report against.</p>
            <p><strong>We intend to report against these areas once there is a full reporting period.</strong> No results are available yet. This page describes what will be measured, not what has been achieved.</p>

            <h2>How we measure success</h2>
            <p>Seven areas guide our reporting. The indicators listed with each are the measures we plan to track.</p>

            <dl class="report-areas">
                <dt><strong>Access</strong></dt>
                <dd><p>Unique users, opportunities published.</p></dd>

                <dt><strong>Engagement</strong></dt>
                <dd><p>Returning visitors, subscribers, saves, application clicks.</p></dd>

                <dt><strong>Impact</strong></dt>
                <dd><p>Reported interviews, placements and professional connections.</p></dd>

                <dt><strong>Quality</strong></dt>
                <dd><p>Satisfaction, relevance, expired listing rates.</p></dd>

                <dt><strong>Employer engagement</strong></dt>
                <dd><p>Advertisers, repeat clients, screening engagements.</p></dd>

                <dt><strong>Financial sustainability</strong></dt>
                <dd><p>Revenue, recurring clients, operating cost recovery.</p></dd>

                <dt><strong>Talent intelligence</strong></dt>
                <dd><p>Skills demand, eligibility patterns, sector recruitment trends.</p></dd>
            </dl>

            <h2>Stay informed</h2>
            <p>For updates, write to <a href="mailto:{{ config('seo.contact_email') }}">{{ config('seo.contact_email') }}</a>. The newsletter is paused while we prepare its first issue.</p>
        </div>

        <nav class="page-links" aria-label="More about plusthree">
            <ul>
                <li><a href="{{ route('home') }}#about">About plusthree</a></li>
                <li><a href="{{ route('faq') }}">Frequently asked questions</a></li>
            </ul>
        </nav>
    </div>
@endsection
