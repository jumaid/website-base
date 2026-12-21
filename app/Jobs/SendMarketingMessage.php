<?php

namespace App\Jobs;

use App\Enums\MarketingMessageStatus;
use App\Models\MarketingMessage;
use App\Services\MarketingMessageService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Works through a promotional message's audience in the background (MKT-008). Safe to retry: recipients already
 * reached are recorded and skipped. A job that gives up marks the message failed and shows under Failed jobs.
 */
class SendMarketingMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $marketingMessageId)
    {
        $this->afterCommit();
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function handle(MarketingMessageService $messages): void
    {
        $message = MarketingMessage::query()->find($this->marketingMessageId);

        if ($message === null || $message->status === MarketingMessageStatus::Sent) {
            return;
        }

        $messages->deliver($message);
    }

    public function failed(?Throwable $exception): void
    {
        MarketingMessage::query()->whereKey($this->marketingMessageId)->update(['status' => MarketingMessageStatus::Failed->value]);
    }
}
