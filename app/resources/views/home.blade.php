@extends('layouts.site')

@push('structured-data')
    @include('partials.json-ld', ['data' => \App\Support\StructuredData::website()])
@endpush

@section('content')
    <section class="search-band" aria-labelledby="page-title">
        <div class="wrap">
            <div class="search-intro">
                <h1 id="page-title">Your talent. Your next move.</h1>
                <p>Find work across Africa and beyond.</p>
            </div>
            <form class="search-form" action="{{ route('jobs.index') }}" method="get" role="search">
                <div class="search-field">
                    <label for="q" class="visually-hidden">Search jobs</label>
                    <input id="q" name="q" maxlength="100" placeholder="Job title, skill or keyword">
                </div>
                <button class="button" type="submit">
                    Find jobs
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/></svg>
                </button>
            </form>
        </div>
    </section>

    <div class="wrap content-grid">
        <section id="jobs" class="job-section" aria-labelledby="jobs-heading">
            <div class="section-heading">
                <h2 id="jobs-heading">Latest opportunities</h2>
            </div>

            @if ($closingSoonCount > 0)
                <p class="urgency-bar">
                    <strong>{{ $closingSoonCount }}</strong>
                    {{ $closingSoonCount === 1 ? 'role closes' : 'roles close' }} within a week.
                    <a href="{{ route('jobs.index', ['closing' => 'soon']) }}">See what’s closing soon</a>
                </p>
            @endif

            @forelse ($jobs as $job)
                @include('partials.job-row', ['job' => $job])
            @empty
                <div class="empty-state">
                    <h3>No jobs published yet.</h3>
                    <p>New roles appear here as soon as they are published. Check back soon.</p>
                </div>
            @endforelse

            @if ($jobs->isNotEmpty())
                @include('partials.pagination', ['paginator' => $jobs])
            @endif
        </section>

        <div class="side-column">
            @if ($events->isNotEmpty())
                <section class="events-block" aria-labelledby="events-heading">
                    <div class="section-heading">
                        <h2 id="events-heading">Events</h2>
                        <span>Meet &amp; learn</span>
                    </div>

                    <ul class="event-list">
                        @foreach ($events as $event)
                            @php($when = $event->startsAtNairobi())
                            <li class="event-row">
                                @if ($loop->first && $event->banner_path)
                                    <figure class="event-banner">
                                        <img src="{{ Storage::disk('public')->url($event->banner_path) }}"
                                             alt="{{ $event->banner_alt }}"
                                             width="1200"
                                             height="675"
                                             loading="lazy">
                                    </figure>
                                @endif
                                <p class="event-when">
                                    <time datetime="{{ $event->starts_at->toIso8601String() }}">
                                        {{ $when->format('D j M') }}@if ($when->format('H:i') !== '00:00')
                                            · {{ $when->format('g:i a') }}
                                        @endif
                                    </time>
                                </p>
                                <h3>
                                    @if ($event->safeUrl())
                                        <a href="{{ $event->safeUrl() }}" rel="noopener">{{ $event->title }}</a>
                                    @else
                                        {{ $event->title }}
                                    @endif
                                </h3>
                                @if (filled($event->location))
                                    <p class="event-where">{{ $event->location }}</p>
                                @endif
                                @if (filled($event->description))
                                    <p class="event-about">{{ $event->description }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <aside id="career" class="career-column" aria-labelledby="career-heading">
                <div class="section-heading">
                    <h2 id="career-heading">The Career Edit</h2>
                    <span>Read &amp; grow</span>
                </div>

                @if ($leadArticle)
                    <article class="lead-story">
                        @if ($leadArticle->featured_image_path)
                            @include('partials.article-art', ['article' => $leadArticle])
                        @else
                            <div class="story-art" aria-hidden="true">
                                <div class="cover-title">More than<br>a job title.<span>Your story.</span></div>
                            </div>
                        @endif
                        <p class="story-category">{{ $leadArticle->categories->first()?->name ?? 'The Career Edit' }}</p>
                        <h3><a href="{{ route('blog.show', $leadArticle->slug) }}">{{ $leadArticle->title }}</a></h3>
                        @if ($leadArticle->excerpt)
                            <p>{{ $leadArticle->excerpt }}</p>
                        @endif
                        <p class="story-link"><a href="{{ route('blog.show', $leadArticle->slug) }}">Read the guide</a></p>
                    </article>

                    @foreach ($moreArticles as $article)
                        <article class="small-story">
                            <p class="story-category">{{ $article->categories->first()?->name ?? 'The Career Edit' }}</p>
                            <h3><a href="{{ route('blog.show', $article->slug) }}">{{ $article->title }}</a></h3>
                            @if ($article->excerpt)
                                <p>{{ $article->excerpt }}</p>
                            @endif
                        </article>
                    @endforeach

                    <p class="listing-footnote"><a href="{{ route('blog.index') }}">All posts</a></p>
                @else
                    <div class="empty-state">
                        <h3>No guides published yet.</h3>
                        <p>Practical career advice appears here once an article is published.</p>
                    </div>
                @endif
            </aside>
        </div>
    </div>

    <section class="about-band" id="about">
        <div class="wrap about-grid">
            <div class="about-intro">
                <h2>African talent.<br>Global possibility.</h2>
                <p class="tagline">WHERE AFRICA’S GEMS MEET GLOBAL WORK.</p>
            </div>
            <div class="about-story">
                <p>Plusthree is an Africa-focused opportunity access and talent intelligence platform connecting African professionals with the global social impact ecosystem.</p>
                <p class="about-hint">Open a section to read our story, what we do, our principles, and our vision.</p>
            </div>
        </div>
    </section>

    <section class="wrap about-detail" aria-label="About plusthree">
        <div class="about-dropdowns">
            <details class="about-dropdown" id="who-we-are">
                <summary>Who we are</summary>
                <div class="about-dropdown-body">
                    <blockquote class="about-quote">
                        <p>“We believe that talent is universal, but access to opportunity is not.”</p>
                    </blockquote>
                    <p>Founded by an African social impact professional with over 15 years of sector experience, Plusthree was established to democratize access to opportunity information and increase the visibility of African talent within the global social impact ecosystem.</p>
                    <p>Across Africa, highly skilled professionals often miss out on opportunities not because they lack qualifications or experience, but because information does not reach them, professional networks are inaccessible, or recruitment platforms do not adequately account for their geographical realities. Plusthree exists to help close this gap.</p>
                </div>
            </details>

            <details class="about-dropdown" id="what-we-do">
                <summary>What we do</summary>
                <div class="about-dropdown-body">
                    <div class="about-doing-grid">
                        <div>
                            <h3>We curate</h3>
                            <p>Global, regional and local opportunities accessible to African talent, with a focus on the social impact ecosystem: employment, consultancies, fellowships, internships, board appointments, funding and professional development.</p>
                        </div>
                        <div>
                            <h3>We review</h3>
                            <p>Opportunities for relevance, geographical eligibility and accessibility to Africa-based professionals. Where possible, we prioritize organizations with a demonstrated openness to recruiting African talent.</p>
                        </div>
                        <div>
                            <h3>We commit</h3>
                            <p>To keeping access to opportunity information free, and to strengthening connections between African talent and the organizations looking to recruit, build partnerships and deliver meaningful impact.</p>
                        </div>
                    </div>
                </div>
            </details>

            <details class="about-dropdown" id="guiding-principles">
                <summary>Guiding principles</summary>
                <div class="about-dropdown-body">
                    <ul class="about-principles">
                        <li><strong>Equity of access</strong> Information should not be reserved for those with established networks.</li>
                        <li><strong>African talent visibility</strong> African professionals are globally competitive talent.</li>
                        <li><strong>Quality over quantity</strong> Opportunities should be relevant, credible and accessible.</li>
                        <li><strong>Human-centered technology</strong> Technology should support human judgment.</li>
                        <li><strong>Integrity and transparency</strong> Be clear about selection and services.</li>
                        <li><strong>Dignity in recruitment</strong> Assess capability, potential and experience without unnecessary barriers.</li>
                    </ul>
                </div>
            </details>

            <details class="about-dropdown" id="vision-and-mission">
                <summary>Vision and mission</summary>
                <div class="about-dropdown-body">
                    <div class="about-vision-grid">
                        <div>
                            <h3>Vision</h3>
                            <p>A world in which African talent has equitable access to global opportunities, professional networks and platforms for influence.</p>
                        </div>
                        <div>
                            <h3>Mission</h3>
                            <p>To democratize access to opportunity information, connect African talent with the global social impact ecosystem, and support organizations in accessing the skills, networks and intelligence they need to deliver impact.</p>
                        </div>
                    </div>
                </div>
            </details>
        </div>

        <nav class="page-links" aria-label="More about plusthree">
            <ul>
                <li><a href="{{ route('faq') }}">Frequently asked questions</a></li>
                <li><a href="{{ route('report') }}">Our reporting</a></li>
            </ul>
        </nav>
    </section>

    <section class="wrap publishing" id="publishing">
        <h2>Have an opportunity to share?</h2>
        <p>Publishing is managed by the plusthree team. <a href="{{ route('employers.show') }}">Send us an opportunity</a> or email <a href="mailto:info@plusthree.io">info@plusthree.io</a>.</p>
    </section>
@endsection
