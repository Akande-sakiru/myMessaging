<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Message;
use App\Jobs\SendMessageJob;

class RetryFailedMessages extends Command
{
    protected $signature = 'messages:retry-failed';
    protected $description = 'Retry failed messages whose next_retry_at is due';

    public function handle(): int
    {
        $now = now();

        $messages = Message::where('status', 'failed')
            ->whereNotNull('next_retry_at')
            ->where('next_retry_at', '<=', $now)
            ->whereColumn('retry_count', '<', 'max_retries') // only if under limit
            ->get();


        if ($messages->isEmpty()) {
            $this->info('No failed messages ready to retry.');
            return Command::SUCCESS;
        }

        foreach ($messages as $message) {
            SendMessageJob::dispatch($message);
            $message->update(['status' => 'draft']);
            $this->info("Retrying message ID: {$message->id}");
        }

        return Command::SUCCESS;
    }
}
