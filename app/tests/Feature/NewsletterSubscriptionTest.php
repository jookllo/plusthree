<?php

namespace Tests\Feature;

use App\Enums\SubscriberStatus;
use App\Mail\NewsletterConfirmationEmail;
use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_banner_appears_on_public_pages(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('newsletter-dialog', false)
            ->assertSee('Jobs, fellowships and advice, once a week.');
    }

    public function test_the_banner_stays_hidden_after_a_dismissal(): void
    {
        $this->withCookie('plusthree_newsletter_seen', '1')
            ->get('/')
            ->assertOk()
            ->assertDontSee('newsletter-dialog', false);
    }

    public function test_a_paused_newsletter_hides_the_dialog_and_blocks_signups(): void
    {
        config(['newsletter.paused' => true]);

        $this->get('/')->assertOk()->assertDontSee('newsletter-dialog', false);

        $this->post('/newsletter', ['email' => 'reader@example.com'])
            ->assertRedirect()
            ->assertSessionHas('newsletter_status', 'The newsletter is paused. Please check back later.');

        $this->assertDatabaseCount('subscribers', 0);
    }

    public function test_a_signup_creates_a_pending_subscriber_and_sends_a_confirmation(): void
    {
        Mail::fake();

        $this->post('/newsletter', ['email' => 'Reader@Example.com'])
            ->assertRedirect()
            ->assertSessionHas('newsletter_status');

        $this->assertDatabaseHas('subscribers', [
            'email' => 'reader@example.com',
            'status' => SubscriberStatus::Pending->value,
            'source' => 'banner',
        ]);

        Mail::assertSent(NewsletterConfirmationEmail::class, function (NewsletterConfirmationEmail $mail): bool {
            return $mail->hasTo('reader@example.com')
                && str_contains($mail->subscriber->confirmationUrl(), '/newsletter/confirm/');
        });
    }

    public function test_an_invalid_address_is_rejected(): void
    {
        Mail::fake();

        $this->post('/newsletter', ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('subscribers', 0);
        Mail::assertNothingSent();
    }

    public function test_the_honeypot_does_not_create_a_subscriber(): void
    {
        Mail::fake();

        $this->post('/newsletter', [
            'email' => 'bot@example.com',
            'website' => 'spam',
        ])->assertRedirect();

        $this->assertDatabaseCount('subscribers', 0);
        Mail::assertNothingSent();
    }

    public function test_a_confirmed_subscriber_is_not_added_twice(): void
    {
        Mail::fake();

        Subscriber::create([
            'email' => 'reader@example.com',
            'status' => SubscriberStatus::Confirmed,
        ]);

        $this->post('/newsletter', ['email' => 'reader@example.com'])
            ->assertRedirect()
            ->assertSessionHas('newsletter_status', 'You are already on the list. Thank you.');

        $this->assertDatabaseCount('subscribers', 1);
        Mail::assertNothingSent();
    }

    public function test_the_confirmation_link_confirms_the_subscriber(): void
    {
        $subscriber = Subscriber::create([
            'email' => 'reader@example.com',
            'status' => SubscriberStatus::Pending,
        ]);

        $this->get($subscriber->confirmationUrl())
            ->assertRedirect('/')
            ->assertSessionHas('newsletter_status');

        $this->assertSame(SubscriberStatus::Confirmed, $subscriber->fresh()->status);
        $this->assertNotNull($subscriber->fresh()->confirmed_at);
    }

    public function test_an_unknown_confirmation_token_is_handled(): void
    {
        $this->get('/newsletter/confirm/not-a-token')
            ->assertRedirect('/')
            ->assertSessionHas('newsletter_status');
    }

    public function test_the_unsubscribe_page_requires_a_deliberate_submit(): void
    {
        $subscriber = Subscriber::create([
            'email' => 'reader@example.com',
            'status' => SubscriberStatus::Confirmed,
        ]);

        $this->get($subscriber->unsubscribeUrl())
            ->assertOk()
            ->assertSee('reader@example.com')
            ->assertSee('Unsubscribe');

        $this->assertSame(SubscriberStatus::Confirmed, $subscriber->fresh()->status);

        $this->post(route('newsletter.unsubscribe.submit', ['token' => $subscriber->token]))
            ->assertRedirect('/');

        $this->assertSame(SubscriberStatus::Unsubscribed, $subscriber->fresh()->status);
        $this->assertNotNull($subscriber->fresh()->unsubscribed_at);
    }

    public function test_a_subscriber_can_be_put_back_to_pending(): void
    {
        $subscriber = Subscriber::create([
            'email' => 'reader@example.com',
            'status' => SubscriberStatus::Confirmed,
        ]);

        $this->assertNotNull($subscriber->confirmed_at);

        $subscriber->markPending();

        $subscriber = $subscriber->fresh();
        $this->assertSame(SubscriberStatus::Pending, $subscriber->status);
        $this->assertNull($subscriber->confirmed_at);
        $this->assertNull($subscriber->unsubscribed_at);
    }

    public function test_one_click_unsubscribe_works_without_a_session(): void
    {
        $subscriber = Subscriber::create([
            'email' => 'reader@example.com',
            'status' => SubscriberStatus::Confirmed,
        ]);

        $this->post(route('newsletter.unsubscribe.one-click', ['token' => $subscriber->token]))
            ->assertOk()
            ->assertSee('Unsubscribed.');

        $this->assertSame(SubscriberStatus::Unsubscribed, $subscriber->fresh()->status);
    }
}
