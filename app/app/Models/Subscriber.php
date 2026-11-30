<?php

namespace App\Models;

use App\Enums\SubscriberStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * One person on the newsletter list.
 *
 * A signup is pending until the confirmation link is opened, so a mistyped
 * address or a bot cannot put itself on the list. Unsubscribing keeps the row
 * (and its token) so the same address is not silently re-added later; a new
 * signup resets it to pending.
 */
class Subscriber extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'name',
        'status',
        'source',
        'token',
        'confirmed_at',
        'unsubscribed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubscriberStatus::class,
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $subscriber): void {
            $subscriber->token ??= Str::random(48);
        });

        static::saving(function (self $subscriber): void {
            $subscriber->email = mb_strtolower(trim($subscriber->email));

            if ($subscriber->status === SubscriberStatus::Confirmed && $subscriber->confirmed_at === null) {
                $subscriber->confirmed_at = now();
            }

            if ($subscriber->status === SubscriberStatus::Unsubscribed && $subscriber->unsubscribed_at === null) {
                $subscriber->unsubscribed_at = now();
            }
        });
    }

    public function scopeConfirmed(Builder $query): void
    {
        $query->where('status', SubscriberStatus::Confirmed);
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', SubscriberStatus::Pending);
    }

    public function isConfirmed(): bool
    {
        return $this->status === SubscriberStatus::Confirmed;
    }

    public function confirm(): void
    {
        $this->forceFill([
            'status' => SubscriberStatus::Confirmed,
            'confirmed_at' => now(),
            'unsubscribed_at' => null,
        ])->save();
    }

    /**
     * Put a row back into double opt-in, e.g. after an import or a mistaken
     * manual confirmation. The existing token still confirms it.
     */
    public function markPending(): void
    {
        $this->forceFill([
            'status' => SubscriberStatus::Pending,
            'confirmed_at' => null,
            'unsubscribed_at' => null,
        ])->save();
    }

    public function unsubscribe(): void
    {
        $this->forceFill([
            'status' => SubscriberStatus::Unsubscribed,
            'unsubscribed_at' => now(),
        ])->save();
    }

    public function confirmationUrl(): string
    {
        return route('newsletter.confirm', ['token' => $this->token]);
    }

    public function unsubscribeUrl(): string
    {
        return route('newsletter.unsubscribe', ['token' => $this->token]);
    }
}
