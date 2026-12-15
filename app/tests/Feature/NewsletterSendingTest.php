<?php

namespace Tests\Feature;

use App\Enums\NewsletterStatus;
use App\Mail\NewsletterEmail;
use App\Models\Newsletter;
use App\Models\Subscriber;
use App\Support\NewsletterDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class NewsletterSendingTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_sending_is_disabled_unless_the_environment_allows_it(): void
    {
        config(['newsletter.allow_real_sends' => false]);

        $newsletter = Newsletter::create([
            'subject' => 'Locked issue',
            'template' => 'digest',
        ]);

        Subscriber::create(['email' => 'reader@example.com', 'status' => 'confirmed']);

        $this->expectException(RuntimeException::class);

        NewsletterDelivery::sendToSubscribers($newsletter);
    }

    public function test_a_paused_newsletter_cannot_be_sent_or_tested(): void
    {
        config([
            'newsletter.paused' => true,
            'newsletter.allow_real_sends' => true,
        ]);

        $newsletter = Newsletter::create(['subject' => 'Paused issue', 'template' => 'digest']);
        Subscriber::create(['email' => 'reader@example.com', 'status' => 'confirmed']);

        try {
            NewsletterDelivery::sendToSubscribers($newsletter);
            $this->fail('A paused newsletter must not send to subscribers.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The newsletter is paused.', $exception->getMessage());
        }

        try {
            NewsletterDelivery::sendTest($newsletter, 'owner@example.com');
            $this->fail('A paused newsletter must not send a test.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The newsletter is paused.', $exception->getMessage());
        }
    }

    public function test_it_sends_once_per_confirmed_subscriber_and_records_deliveries(): void
    {
        config([
            'newsletter.allow_real_sends' => true,
            'mail.default' => 'log',
        ]);

        Mail::fake();

        $newsletter = Newsletter::create([
            'subject' => 'Weekly roles',
            'template' => 'digest',
        ]);

        Subscriber::create(['email' => 'one@example.com', 'status' => 'confirmed']);
        Subscriber::create(['email' => 'two@example.com', 'status' => 'confirmed']);
        Subscriber::create(['email' => 'pending@example.com', 'status' => 'pending']);

        $result = NewsletterDelivery::sendToSubscribers($newsletter);

        $this->assertSame(2, $result['sent']);
        $this->assertSame(0, $result['failed']);
        $this->assertDatabaseCount('newsletter_deliveries', 2);
        $this->assertSame(NewsletterStatus::Sent, $newsletter->fresh()->status);
        $this->assertSame(2, $newsletter->fresh()->delivered_count);

        Mail::assertSent(NewsletterEmail::class, 2);
        Mail::assertNotSent(NewsletterEmail::class, fn (NewsletterEmail $mail): bool => $mail->hasTo('pending@example.com'));
    }

    public function test_resend_batches_recipients_and_keeps_the_unsubscribe_headers(): void
    {
        config([
            'newsletter.allow_real_sends' => true,
            'mail.default' => 'resend',
            'services.resend.key' => 're_test_key',
        ]);

        Http::fake([
            'api.resend.com/emails/batch' => Http::response(['data' => [['id' => 'one'], ['id' => 'two']]], 200),
        ]);

        $newsletter = Newsletter::create([
            'subject' => 'Batched issue',
            'template' => 'digest',
        ]);

        Subscriber::create(['email' => 'one@example.com', 'status' => 'confirmed']);
        Subscriber::create(['email' => 'two@example.com', 'status' => 'confirmed']);

        $result = NewsletterDelivery::sendToSubscribers($newsletter);

        $this->assertSame(2, $result['sent']);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.resend.com/emails/batch'
                && count($request['data']) === 2
                && $request->hasHeader('Authorization', 'Bearer re_test_key')
                && isset($request['data'][0]['headers']['List-Unsubscribe'])
                && $request['data'][0]['headers']['List-Unsubscribe-Post'] === 'List-Unsubscribe=One-Click';
        });
    }
}
