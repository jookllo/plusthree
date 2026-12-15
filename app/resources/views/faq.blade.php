@extends('layouts.site')

@section('title', 'FAQ — Plusthree')
@section('meta-description', 'What Plusthree (+3) is, who it is for, how opportunities are selected, how to apply, and how organizations can advertise — answers to common questions.')

@section('content')
    <section class="page-band" aria-labelledby="faq-title">
        <div class="wrap">
            <p class="band-kicker">About +3</p>
            <h1 id="faq-title">Frequently asked questions</h1>
        </div>
    </section>

    <div class="wrap listing-page faq-page">
        <p class="faq-intro">
            Short answers to the questions we are asked most — what +3 is, who it is for,
            how opportunities are chosen, and how to apply or advertise.
            Select a question to read its answer.
        </p>

        <section class="faq-group" aria-labelledby="faq-about-heading">
            <div class="section-heading">
                <h2 id="faq-about-heading">About +3</h2>
            </div>

            <div class="faq-list">
                <details class="faq-item">
                    <summary>Who is +3?</summary>
                    <p>+3 is an opportunity access and talent intelligence platform connecting African professionals with the global social impact ecosystem.</p>
                </details>

                <details class="faq-item">
                    <summary>Why was +3 created?</summary>
                    <p>To reduce information barriers and make credible opportunities more visible and accessible to African talent.</p>
                </details>

                <details class="faq-item">
                    <summary>Who can benefit?</summary>
                    <p>Students, graduates, mid-career professionals, senior leaders, consultants, Board candidates and organizations seeking African talent.</p>
                </details>

                <details class="faq-item">
                    <summary>Is +3 a recruitment agency?</summary>
                    <p>No. +3 is primarily an opportunity access and talent intelligence platform, with proposed advertising, screening and talent discovery services. Employers retain hiring decisions.</p>
                </details>

                <details class="faq-item">
                    <summary>Is it free?</summary>
                    <p>Access to publicly listed opportunities is free. Specialized organizational services and optional premium tools may attract a fee.</p>
                </details>
            </div>
        </section>

        <section class="faq-group" aria-labelledby="faq-opportunities-heading">
            <div class="section-heading">
                <h2 id="faq-opportunities-heading">Opportunities</h2>
            </div>

            <div class="faq-list">
                <details class="faq-item">
                    <summary>How are opportunities selected?</summary>
                    <p>We review credibility, relevance, geographical eligibility and accessibility to African talent.</p>
                </details>

                <details class="faq-item">
                    <summary>Does +3 only feature nonprofit opportunities?</summary>
                    <p>Our focus is social impact, including nonprofits, foundations, research institutions, social enterprises, impact investors, development organizations and mission-driven businesses.</p>
                </details>

                <details class="faq-item">
                    <summary>Can an organization advertise?</summary>
                    <p>Yes. Organizations can share an opportunity through the <a href="{{ route('employers.show') }}">employer form</a> or contact the team.</p>
                </details>

                <details class="faq-item">
                    <summary>Can +3 help identify suitable candidates?</summary>
                    <p>Proposed services include human-led screening, longlisting, targeted promotion and curated talent discovery.</p>
                </details>

                <details class="faq-item">
                    <summary>Can +3 help identify fundraising and networking events?</summary>
                    <p>The proposed strategic events intelligence service will identify convenings aligned with fundraising, partnership and external engagement objectives.</p>
                </details>
            </div>
        </section>

        <section class="faq-group" aria-labelledby="faq-using-heading">
            <div class="section-heading">
                <h2 id="faq-using-heading">Using +3</h2>
            </div>

            <div class="faq-list">
                <details class="faq-item">
                    <summary>How do I apply?</summary>
                    <p>Follow the instructions or link in each listing. Unless stated otherwise, apply directly to the recruiting organization.</p>
                </details>

                <details class="faq-item">
                    <summary>Does +3 guarantee hiring?</summary>
                    <p>No. Recruitment and selection decisions are made independently by employers.</p>
                </details>

                <details class="faq-item">
                    <summary>How does +3 use AI?</summary>
                    <p>We aim to improve discovery, career matching and access to information, prioritizing human judgment, transparency and data protection.</p>
                </details>

                <details class="faq-item">
                    <summary>How is personal information protected?</summary>
                    <p>Today, employer enquiries are stored privately for the team to review and are not published. Before introducing CV uploads and personalized services, +3 will establish privacy, consent, retention and deletion policies. Personal information should not be shared with employers without appropriate consent.</p>
                </details>

                <details class="faq-item">
                    <summary>How can I support +3?</summary>
                    <p>Share opportunities, recommend the platform, provide feedback, sponsor initiatives or partner with us.</p>
                </details>
            </div>
        </section>

        <div class="faq-cta">
            <h2>Still have a question?</h2>
            <p>Organizations can share an opportunity through the employer form, and anyone can reach the team by email.</p>
            <p class="faq-actions">
                <a class="button" href="{{ route('employers.show') }}">Share an opportunity</a>
                <a href="mailto:info@plusthree.io">info@plusthree.io</a>
            </p>
        </div>
    </div>
@endsection
