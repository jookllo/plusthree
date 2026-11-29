<aside class="newsletter-banner" aria-labelledby="newsletter-banner-title">
    <div class="wrap newsletter-banner-inner">
        <div class="newsletter-banner-copy">
            <p class="newsletter-kicker">The Career Edit</p>
            <h2 id="newsletter-banner-title">Jobs, fellowships and advice, once a week.</h2>
            <p>Open roles, new articles and upcoming events for African talent. No spam, unsubscribe any time.</p>
        </div>

        <form class="newsletter-banner-form" method="post" action="{{ route('newsletter.store') }}">
            @csrf
            <label class="visually-hidden" for="newsletter-email">Email address</label>
            <input id="newsletter-email" name="email" type="email" autocomplete="email" required
                   maxlength="190" value="{{ old('email') }}" placeholder="you@example.com">
            <div class="newsletter-hp" aria-hidden="true">
                <label for="newsletter-website">Leave this field empty</label>
                <input id="newsletter-website" type="text" name="website" tabindex="-1" autocomplete="off">
            </div>
            <button class="button" type="submit">Subscribe</button>
        </form>

        <form class="newsletter-dismiss-form" method="post" action="{{ route('newsletter.dismiss') }}">
            @csrf
            <button class="newsletter-dismiss" type="submit">Not now</button>
        </form>
    </div>

    @error('email')
        <p class="newsletter-error wrap" role="alert">{{ $message }}</p>
    @enderror
</aside>
