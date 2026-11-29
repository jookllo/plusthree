<dialog id="newsletter-dialog" class="newsletter-dialog" aria-labelledby="newsletter-title" aria-describedby="newsletter-description">
    <div class="newsletter-dialog-inner">
        <button type="button" class="newsletter-dialog-close" data-newsletter-close aria-label="Close newsletter signup">&times;</button>

        <p class="newsletter-kicker">The Career Edit</p>
        <h2 id="newsletter-title">Jobs, fellowships and advice, once a week.</h2>
        <p id="newsletter-description" class="newsletter-dialog-lede">Open roles, new articles and upcoming events for African talent. One email a week, no spam, unsubscribe any time.</p>

        <form class="newsletter-dialog-form" method="post" action="{{ route('newsletter.store') }}">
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

        @error('email')
            <p class="newsletter-error" role="alert">{{ $message }}</p>
        @enderror

        <div class="newsletter-dialog-foot">
            <button type="button" class="newsletter-later" data-newsletter-close>Not now</button>
            <span>We only use your address for this newsletter.</span>
        </div>
    </div>
</dialog>

<script>
    (function () {
        var dialog = document.getElementById('newsletter-dialog');
        if (!dialog || typeof dialog.showModal !== 'function') {
            return;
        }

        var cookie = 'plusthree_newsletter_seen=1; Max-Age={{ 60 * 60 * 24 * 180 }}; Path=/; SameSite=Lax';
        var opened = false;

        function remember() {
            document.cookie = cookie;
        }

        function open() {
            if (opened || dialog.open) {
                return;
            }
            opened = true;
            dialog.showModal();
            var email = dialog.querySelector('#newsletter-email');
            if (email) {
                email.focus();
            }
        }

        function close() {
            remember();
            if (dialog.open) {
                dialog.close();
            }
        }

        dialog.querySelectorAll('[data-newsletter-close]').forEach(function (button) {
            button.addEventListener('click', close);
        });

        dialog.addEventListener('cancel', function (event) {
            event.preventDefault();
            close();
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                close();
            }
        });

        @if ($errors->has('email'))
            open();
        @else
            window.setTimeout(open, 3500);
        @endif
    })();
</script>
