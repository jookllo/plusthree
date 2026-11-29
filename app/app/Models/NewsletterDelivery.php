<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One address in one newsletter send. Kept separately from the subscriber so
 * a retry can skip the addresses that already received the issue, and so a
 * failure has an owner.
 */
class NewsletterDelivery extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'newsletter_id',
        'subscriber_id',
        'email',
        'status',
        'error',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function newsletter(): BelongsTo
    {
        return $this->belongsTo(Newsletter::class);
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }
}
