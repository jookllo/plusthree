<?php

namespace App\Http\Controllers;

use App\Mail\NewsletterConfirmationEmail;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The public side of the newsletter: signup, double opt-in and unsubscribe.
 *
 * Signups always start pending. Only the confirmation link moves an address to
 * the audience, so a typo or a bot cannot put itself on the list.
 */
class NewsletterController extends Controller
{
    public const COOKIE = 'plusthree_newsletter_seen';

    public function store(Request $request): RedirectResponse
    {
        if (config('newsletter.paused')) {
            return redirect()->back()->with(
                'newsletter_status',
                'The newsletter is paused. Please check back later.',
            );
        }

        if (filled($request->input('website'))) {
            // Honeypot: answer like a success so bots do not learn anything.
            return $this->subscribed('Check your inbox to confirm.');
        }

        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);

        $email = mb_strtolower(trim($data['email']));
        $subscriber = Subscriber::query()->where('email', $email)->first();

        if ($subscriber?->isConfirmed()) {
            return $this->subscribed('You are already on the list. Thank you.');
        }

        if ($subscriber === null) {
            $subscriber = new Subscriber([
                'email' => $email,
                'name' => $data['name'] ?? null,
                'status' => 'pending',
                'source' => 'banner',
            ]);
        } else {
            $subscriber->forceFill([
                'status' => 'pending',
                'name' => $data['name'] ?? $subscriber->name,
                'confirmed_at' => null,
                'unsubscribed_at' => null,
            ]);
        }

        $subscriber->save();

        try {
            Mail::to($subscriber->email)->send(new NewsletterConfirmationEmail($subscriber));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->back()->with(
                'newsletter_status',
                'We could not send the confirmation email just now. Please try again.',
            );
        }

        return $this->subscribed('Check your inbox to confirm your subscription.');
    }

    public function confirm(string $token): RedirectResponse
    {
        $subscriber = Subscriber::query()->where('token', $token)->first();

        if ($subscriber === null) {
            return redirect()->route('home')->with(
                'newsletter_status',
                'That confirmation link is no longer valid. Please sign up again.',
            );
        }

        $subscriber->confirm();

        return redirect()->route('home')
            ->with('newsletter_status', 'You are subscribed. Welcome to the list.')
            ->withCookie($this->seenCookie());
    }

    public function unsubscribeForm(string $token): View|RedirectResponse
    {
        $subscriber = Subscriber::query()->where('token', $token)->first();

        if ($subscriber === null) {
            return redirect()->route('home')->with(
                'newsletter_status',
                'That unsubscribe link is no longer valid.',
            );
        }

        return view('newsletter.unsubscribe', [
            'subscriber' => $subscriber,
        ]);
    }

    public function unsubscribe(Request $request, string $token): RedirectResponse
    {
        $subscriber = Subscriber::query()->where('token', $token)->first();

        if ($subscriber === null) {
            return redirect()->route('home')->with(
                'newsletter_status',
                'That unsubscribe link is no longer valid.',
            );
        }

        $subscriber->unsubscribe();

        return redirect()->route('home')
            ->with('newsletter_status', 'You have been unsubscribed. You can sign up again at any time.')
            ->withCookie($this->seenCookie());
    }

    /**
     * RFC 8058 one-click unsubscribe, called by mailbox providers without a
     * session or CSRF token. It is excluded from CSRF in bootstrap/app.php.
     */
    public function oneClickUnsubscribe(string $token): Response
    {
        $subscriber = Subscriber::query()->where('token', $token)->first();

        $subscriber?->unsubscribe();

        return response('Unsubscribed.', 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function dismiss(): RedirectResponse
    {
        return redirect()->back()->withCookie($this->seenCookie());
    }

    private function subscribed(string $message): RedirectResponse
    {
        return redirect()->back()
            ->with('newsletter_status', $message)
            ->withCookie($this->seenCookie());
    }

    private function seenCookie(): Cookie
    {
        return cookie(self::COOKIE, '1', 60 * 24 * 180);
    }
}
