@extends('layouts.site')

@section('title', 'Unsubscribe — Plusthree')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="page-band">
        <div class="wrap">
            <p class="band-kicker">The Career Edit</p>
            <h1>Unsubscribe</h1>
        </div>
    </section>

    <div class="wrap listing-page">
        <div class="newsletter-unsubscribe">
            @if ($subscriber->isConfirmed())
                <p>Stop sending the newsletter to <strong>{{ $subscriber->email }}</strong>?</p>
                <form method="post" action="{{ route('newsletter.unsubscribe.submit', ['token' => $subscriber->token]) }}">
                    @csrf
                    <button class="button" type="submit">Unsubscribe</button>
                    <a class="newsletter-keep" href="{{ route('home') }}">Keep me subscribed</a>
                </form>
            @else
                <p><strong>{{ $subscriber->email }}</strong> is not currently subscribed.</p>
                <p><a class="button" href="{{ route('home') }}">Back to plusthree</a></p>
            @endif
        </div>
    </div>
@endsection
