<?php

namespace App\Support;

use App\Enums\NewsletterStatus;
use App\Mail\NewsletterEmail;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery as DeliveryRecord;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Sends a newsletter and records what happened.
 *
 * The deployment has no queue worker, so this runs in the panel request.
 * Production uses Resend's batch endpoint (100 recipients per request);
 * any other mailer is sent one message at a time, which is what UAT needs
 * when the log driver is on.
 */
final class NewsletterDelivery
{
    /**
     * Send one copy to a single address, with the unsubscribe link disabled
     * from doing anything permanent because the address is not a real
     * subscriber.
     */
    public static function sendTest(Newsletter $newsletter, string $address): void
    {
        if (config('newsletter.paused')) {
            throw new RuntimeException('The newsletter is paused.');
        }

        $subscriber = new Subscriber([
            'email' => $address,
            'token' => Str::random(48),
        ]);

        Mail::to($address)->send(new NewsletterEmail($newsletter, $subscriber, isTest: true));
    }

    /**
     * @return array{sent: int, failed: int, skipped: int}
     */
    public static function sendToSubscribers(Newsletter $newsletter): array
    {
        if (config('newsletter.paused')) {
            throw new RuntimeException('The newsletter is paused.');
        }

        if (! config('newsletter.allow_real_sends')) {
            throw new RuntimeException('Sending to the list is disabled on this environment. Use “Send test” instead.');
        }

        $alreadySent = $newsletter->deliveries()
            ->where('status', 'sent')
            ->whereNotNull('subscriber_id')
            ->pluck('subscriber_id');

        $subscribers = Subscriber::query()
            ->confirmed()
            ->whereNotIn('id', $alreadySent)
            ->orderBy('id')
            ->get();

        if ($subscribers->isEmpty()) {
            throw new RuntimeException('There are no confirmed subscribers waiting for this issue.');
        }

        @set_time_limit(0);

        $newsletter->forceFill(['status' => NewsletterStatus::Sending, 'error' => null])->save();

        $sections = $newsletter->sections();
        $sent = 0;
        $failed = 0;
        $errors = [];

        foreach ($subscribers->chunk((int) config('newsletter.batch_size', 100)) as $chunk) {
            if (self::canBatchThroughResend()) {
                [$chunkSent, $chunkFailed, $chunkErrors] = self::sendChunkThroughResend($newsletter, $chunk, $sections);
            } else {
                [$chunkSent, $chunkFailed, $chunkErrors] = self::sendChunkThroughMailer($newsletter, $chunk);
            }

            $sent += $chunkSent;
            $failed += $chunkFailed;
            $errors = array_merge($errors, $chunkErrors);
        }

        $newsletter->forceFill([
            'status' => $failed > 0 ? NewsletterStatus::Failed : NewsletterStatus::Sent,
            'recipients_count' => $sent + $failed,
            'delivered_count' => $sent,
            'failed_count' => $failed,
            'error' => $errors === [] ? null : mb_substr(implode(' | ', array_slice($errors, 0, 10)), 0, 1000),
            'sent_at' => now(),
        ])->save();

        return ['sent' => $sent, 'failed' => $failed, 'skipped' => 0];
    }

    private static function canBatchThroughResend(): bool
    {
        return config('mail.default') === 'resend' && filled(config('services.resend.key'));
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Subscriber>  $subscribers
     * @param  array{jobs: \Illuminate\Support\Collection, articles: \Illuminate\Support\Collection, events: \Illuminate\Support\Collection}  $sections
     * @return array{0: int, 1: int, 2: list<string>}
     */
    private static function sendChunkThroughResend(Newsletter $newsletter, $subscribers, array $sections): array
    {
        $payloads = $subscribers->map(function (Subscriber $subscriber) use ($newsletter, $sections): array {
            $view = [
                'newsletter' => $newsletter,
                'subscriber' => $subscriber,
                'sections' => $sections,
                'isTest' => false,
            ];

            $payload = [
                'from' => sprintf('%s <%s>', config('newsletter.from_name'), $newsletter->senderAddress()),
                'to' => [$subscriber->email],
                'subject' => $newsletter->subject,
                'html' => view('emails.newsletter', $view)->render(),
                'text' => view('emails.newsletter-text', $view)->render(),
                'headers' => [
                    'List-Unsubscribe' => '<'.route('newsletter.unsubscribe.one-click', ['token' => $subscriber->token]).'>',
                    'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
                ],
                'tags' => [
                    ['name' => 'environment', 'value' => app()->environment()],
                    ['name' => 'newsletter', 'value' => (string) $newsletter->id],
                ],
            ];

            if (filled(config('newsletter.reply_to'))) {
                $payload['reply_to'] = config('newsletter.reply_to');
            }

            return $payload;
        })->values()->all();

        $response = Http::withToken((string) config('services.resend.key'))
            ->acceptJson()
            ->post('https://api.resend.com/emails/batch', ['data' => $payloads]);

        if ($response->failed()) {
            $reason = mb_substr((string) ($response->json('message') ?? $response->body()), 0, 300);

            foreach ($subscribers as $subscriber) {
                DeliveryRecord::updateOrCreate(
                    ['newsletter_id' => $newsletter->id, 'email' => $subscriber->email],
                    ['subscriber_id' => $subscriber->id, 'status' => 'failed', 'error' => $reason],
                );
            }

            return [0, $subscribers->count(), [$reason]];
        }

        foreach ($subscribers as $subscriber) {
            DeliveryRecord::updateOrCreate(
                ['newsletter_id' => $newsletter->id, 'email' => $subscriber->email],
                ['subscriber_id' => $subscriber->id, 'status' => 'sent', 'error' => null, 'sent_at' => now()],
            );
        }

        return [$subscribers->count(), 0, []];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Subscriber>  $subscribers
     * @return array{0: int, 1: int, 2: list<string>}
     */
    private static function sendChunkThroughMailer(Newsletter $newsletter, $subscribers): array
    {
        $sent = 0;
        $failed = 0;
        $errors = [];

        foreach ($subscribers as $subscriber) {
            try {
                Mail::to($subscriber->email)->send(new NewsletterEmail($newsletter, $subscriber));
                $sent++;
                DeliveryRecord::updateOrCreate(
                    ['newsletter_id' => $newsletter->id, 'email' => $subscriber->email],
                    ['subscriber_id' => $subscriber->id, 'status' => 'sent', 'error' => null, 'sent_at' => now()],
                );
            } catch (Throwable $exception) {
                report($exception);
                $failed++;
                $errors[] = $subscriber->email.': '.mb_substr($exception->getMessage(), 0, 160);
                DeliveryRecord::updateOrCreate(
                    ['newsletter_id' => $newsletter->id, 'email' => $subscriber->email],
                    ['subscriber_id' => $subscriber->id, 'status' => 'failed', 'error' => mb_substr($exception->getMessage(), 0, 300)],
                );
            }
        }

        return [$sent, $failed, $errors];
    }
}
