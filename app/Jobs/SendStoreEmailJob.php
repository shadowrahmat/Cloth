<?php

namespace App\Jobs;

use App\Services\StoreMailer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendStoreEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public string $templateKey,
        public int $orderId,
    ) {}

    public function handle(StoreMailer $mailer): void
    {
        $mailer->sendForOrder($this->templateKey, $this->orderId);
    }
}
