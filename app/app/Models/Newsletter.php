<?php

namespace App\Models;

use App\Enums\NewsletterStatus;
use App\Enums\NewsletterTemplate;
use App\Support\ArticleBody;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * A newsletter issue.
 *
 * A digest pulls published content at send time; a freeform issue uses the
 * editor body. Nothing is sent until an editor presses Send (or Send test),
 * and the record keeps the counts and failures afterwards.
 */
class Newsletter extends Model
{
    /**
     * Database defaults are not read back on a freshly created model, so the
     * digest sections would look empty until the record is refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'template' => 'digest',
        'include_jobs' => true,
        'include_articles' => true,
        'include_events' => true,
        'status' => 'draft',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'subject',
        'preheader',
        'template',
        'intro',
        'body',
        'include_jobs',
        'include_articles',
        'include_events',
        'status',
        'recipients_count',
        'delivered_count',
        'failed_count',
        'error',
        'sent_at',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'template' => NewsletterTemplate::class,
            'status' => NewsletterStatus::class,
            'include_jobs' => 'boolean',
            'include_articles' => 'boolean',
            'include_events' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(NewsletterDelivery::class);
    }

    public function isDigest(): bool
    {
        return $this->template === NewsletterTemplate::Digest;
    }

    public function isDraft(): bool
    {
        return $this->status === NewsletterStatus::Draft;
    }

    public function isSent(): bool
    {
        return $this->status === NewsletterStatus::Sent;
    }

    public function confirmedCount(): int
    {
        return Subscriber::query()->confirmed()->count();
    }

    public function sentToCount(): int
    {
        return $this->deliveries()->where('status', 'sent')->count();
    }

    public function senderAddress(): string
    {
        return (string) config('newsletter.from');
    }

    public function safeIntro(): HtmlString
    {
        return ArticleBody::render($this->intro);
    }

    public function safeBody(): HtmlString
    {
        return ArticleBody::render($this->body);
    }

    /**
     * The content blocks that exist for this issue. A digest with a section
     * switched off, or with nothing published in it, returns an empty
     * collection so the template can leave the block out entirely.
     *
     * @return array{jobs: Collection<int, JobListing>, articles: Collection<int, Article>, events: Collection<int, Event>}
     */
    public function sections(): array
    {
        $limits = config('newsletter.digest');

        return [
            'jobs' => $this->include_jobs
                ? JobListing::query()->open()->with('company')->latest('published_at')->limit($limits['jobs'])->get()
                : collect(),
            'articles' => $this->include_articles
                ? Article::query()->published()->latest('published_at')->limit($limits['articles'])->get()
                : collect(),
            'events' => $this->include_events
                ? Event::query()->upcoming()->limit($limits['events'])->get()
                : collect(),
        ];
    }
}
