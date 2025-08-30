<?php

namespace App\Jobs;

use App\Models\Contact;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Twilio\Rest\Client;

class SendMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $message;

    /**
     * Create a new job instance.
     */
    public function __construct($message)
    {
        $this->message = $message;
    }


    /**
     * Execute the job.
     */
    // public function handle(): void
    // {

    //     try {
    //         $recipients = [];

    //         // If linked to group, load contacts
    //         if ($this->message->group_id) {
    //             $contacts = Contact::where('group_id', $this->message->group_id)->get();
    //             $recipients = $this->message->message_type === 'sms'
    //                 ? $contacts->pluck('phone')->toArray()
    //                 : $contacts->pluck('email')->toArray();
    //         }

    //         // Add adhoc recipients
    //         if ($this->message->recipients) {
    //             $recipients = array_merge($recipients, explode(',', $this->message->recipients));
    //         }

    //         // Remove empty/nulls
    //         $recipients = array_filter($recipients);

    //         if ($this->message->message_type === 'sms') {
    //             $twilio = new Client(config('services.twilio.sid'), config('services.twilio.token'));
    //             foreach ($recipients as $recipient) {
    //                 $twilio->messages->create(trim($recipient), [
    //                     'from' => config('services.twilio.from'),
    //                     'body' => $this->message->body,
    //                 ]);
    //             }
    //         } elseif ($this->message->message_type === 'email') {
    //             foreach ($recipients as $recipient) {
    //                 Mail::raw($this->message->body, function ($mail) use ($recipient) {
    //                     $mail->to(trim($recipient))
    //                         ->subject($this->message->subject ?? 'No Subject');
    //                 });
    //             }
    //         }

    //         $this->message->update([
    //             'status' => 'sent',
    //             'sent_at' => now(),
    //         ]);
    //     } catch (\Exception $e) {
    //         $this->message->update([
    //             'status' => 'failed',
    //             'retry_count' => $this->message->retry_count + 1,
    //         ]);

    //         throw $e; // so Laravel retries automatically if using `php artisan queue:work`
    //     }
    // }

    public function handle(): void
    {
        try {
            $this->message->update([
                'last_attempt_at' => now(),
            ]);

            $recipients = [];

            if ($this->message->group_id) {
                $contacts = Contact::where('group_id', $this->message->group_id)->get();
                $recipients = $this->message->message_type === 'sms'
                    ? $contacts->pluck('phone')->toArray()
                    : $contacts->pluck('email')->toArray();
            }

            if ($this->message->recipients) {
                $recipients = array_merge($recipients, explode(',', $this->message->recipients));
            }

            $recipients = array_filter($recipients);

            if ($this->message->message_type === 'sms') {
                $twilio = new Client(config('services.twilio.sid'), config('services.twilio.token'));
                foreach ($recipients as $recipient) {
                    $twilio->messages->create(trim($recipient), [
                        'from' => config('services.twilio.from'),
                        'body' => $this->message->message_body,
                    ]);
                }
            } elseif ($this->message->message_type === 'email') {
                foreach ($recipients as $recipient) {
                    Mail::raw($this->message->message_body, function ($mail) use ($recipient) {
                        $mail->to(trim($recipient))
                            ->subject($this->message->email_subject ?? 'No Subject');
                    });
                }
            }

            $this->message->update([
                'status'  => 'sent',
                'sent_at' => now(),
            ]);
        } catch (\Exception $e) {
            $retryCount = $this->message->retry_count + 1;

            if ($retryCount >= $this->message->max_retries) {
                $this->message->update([
                    'status'         => 'permanently_failed',
                    'retry_count'    => $retryCount,
                    'last_attempt_at' => now(),
                    'next_retry_at'  => null, // stop retrying
                ]);
            } else {
                $this->message->update([
                    'status'         => 'failed',
                    'retry_count'    => $retryCount,
                    'last_attempt_at' => now(),
                    'next_retry_at'  => now()->addMinutes(10),
                ]);

                throw $e; // let Laravel retry queue system too
            }
        }
    }
}
