<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Message;
use App\Jobs\SendMessageJob;

class SendScheduledMessages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'messages:send-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch scheduled messages that are due to be sent';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = now();

        // Get messages that are scheduled and due now or earlier
        $messages = Message::where('status', 'scheduled')
            ->where('scheduled_at', '<=', $now)
            ->get();

        if ($messages->isEmpty()) {
            $this->info('No scheduled messages to send.');
            return Command::SUCCESS;
        }

        foreach ($messages as $message) {
            SendMessageJob::dispatch($message);
            $message->update(['status' => 'draft']);
            $this->info("Dispatched message ID: {$message->id}");
        }

        return Command::SUCCESS;
    }
}
