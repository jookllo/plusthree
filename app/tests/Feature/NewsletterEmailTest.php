<?php

namespace Tests\Feature;

use App\Mail\NewsletterEmail;
use App\Models\Article;
use App\Models\Event;
use App\Models\JobListing;
use App\Models\Newsletter;
use App\Models\Subscriber;
use App\Support\NewsletterDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_digest_renders_published_jobs_articles_and_events_only(): void
    {
        $open = JobListing::factory()->open()->create(['title' => 'Open Product Role']);
        JobListing::factory()->closed()->create(['title' => 'Closed Product Role']);

        $article = Article::factory()->published()->create(['title' => 'Published Advice']);
        Article::factory()->scheduled()->create(['title' => 'Future Advice']);

        $event = Event::factory()->create(['title' => 'Nairobi Meetup']);
        Event::factory()->past()->create(['title' => 'Past Meetup']);

        $newsletter = Newsletter::create([
            'subject' => 'Five roles this week',
            'preheader' => 'The roles and reads worth your time.',
            'template' => 'digest',
            'intro' => '<p>Hello from Plusthree.</p>',
        ]);

        $subscriber = Subscriber::create([
            'email' => 'reader@example.com',
            'status' => 'confirmed',
        ]);

        $html = view('emails.newsletter', [
            'newsletter' => $newsletter,
            'subscriber' => $subscriber,
            'sections' => $newsletter->sections(),
            'isTest' => false,
        ])->render();

        $this->assertStringContainsString('The roles and reads worth your time.', $html);
        $this->assertStringContainsString('Open Product Role', $html);
        $this->assertStringContainsString($open->company->name, $html);
        $this->assertStringNotContainsString('Closed Product Role', $html);
        $this->assertStringContainsString('Published Advice', $html);
        $this->assertStringNotContainsString('Future Advice', $html);
        $this->assertStringContainsString('Nairobi Meetup', $html);
        $this->assertStringNotContainsString('Past Meetup', $html);
        $this->assertStringContainsString($subscriber->unsubscribeUrl(), $html);
    }

    public function test_sections_can_be_switched_off(): void
    {
        JobListing::factory()->open()->create(['title' => 'A Role To Hide']);
        Article::factory()->published()->create(['title' => 'An Article To Keep']);

        $newsletter = Newsletter::create([
            'subject' => 'Articles only',
            'template' => 'digest',
            'include_jobs' => false,
            'include_articles' => true,
            'include_events' => false,
        ]);

        $sections = $newsletter->sections();

        $this->assertCount(0, $sections['jobs']);
        $this->assertCount(1, $sections['articles']);
        $this->assertCount(0, $sections['events']);
    }

    public function test_a_freeform_issue_sanitises_the_body(): void
    {
        $newsletter = Newsletter::create([
            'subject' => 'A note from us',
            'template' => 'freeform',
            'body' => '<p>Hello <strong>friends</strong>.</p><script>alert(1)</script>',
        ]);

        $html = $newsletter->safeBody()->toHtml();

        $this->assertStringContainsString('<strong>friends</strong>', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    public function test_a_test_send_goes_through_the_mailer_without_touching_deliveries(): void
    {
        Mail::fake();

        $newsletter = Newsletter::create([
            'subject' => 'Test issue',
            'template' => 'digest',
        ]);

        NewsletterDelivery::sendTest($newsletter, 'owner@example.com');

        Mail::assertSent(NewsletterEmail::class, fn (NewsletterEmail $mail): bool => $mail->isTest
            && $mail->hasTo('owner@example.com'));

        $this->assertDatabaseCount('newsletter_deliveries', 0);
    }
}
