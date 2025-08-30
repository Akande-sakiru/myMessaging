<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Jobs\SendMessageJob;
use App\Models\Message;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class MessageController extends Controller
{
    // public function sendMessage(Request $request)
    // {
    //     $request->validate([
    //         'message_type' => 'required|in:sms,email',
    //         'message_body' => 'required|string',
    //         'email_subject' => 'required_if:message_type,email|string|nullable',
    //         'group_id' => 'nullable|exists:groups,id',
    //         'recipients' => 'nullable|string', // comma-separated emails/phones
    //         'action' => 'required|in:draft,scheduled,sent',
    //         'scheduled_at' => 'nullable|datetime'
    //     ]);

    //     $status = match ($request->action) {
    //         'draft'   => 'draft',
    //         'send'    => 'sent',
    //         'scheduled' => 'scheduled',
    //     };
    //     $message = Message::create([
    //         'group_id'     => $request->group_id,
    //         'message_type' => $request->message_type,
    //         'email_subject'      => $request->email_subject,
    //         'message_body'         => $request->message_body,
    //         'recipients'   => $request->recipients,
    //         'status'       => $status,
    //         'scheduled_at' => $request->action === 'schedule' ? $request->scheduled_at : null,
    //     ]);

    //     // If "send" → dispatch immediately
    //     if ($request->action === 'send') {
    //         SendMessageJob::dispatch($message);
    //     }

    //     return response()->json([
    //         'status'  => true,
    //         'message' => "Message {$status} successfully",
    //         'data'    => $message,
    //     ], 201);
    // }

    public function sendMessage(Request $request)
    {
        $request->validate([
            'message_type'  => 'required|in:sms,email',
            'message_body'  => 'required|string',
            'email_subject' => 'required_if:message_type,email|string|nullable',
            'group_id'      => 'nullable|exists:groups,id',
            'recipients'    => 'nullable|string',
            'action'        => 'required|in:draft,send,schedule',
            'scheduled_at'  => 'nullable|date'
        ]);

        $status = match ($request->action) {
            'draft'    => 'draft',
            'send'     => 'draft',   // mark as pending → job will mark as sent
            'schedule' => 'scheduled',
        };

        $message = Message::create([
            'group_id'      => $request->group_id,
            'message_type'  => $request->message_type,
            'email_subject' => $request->email_subject,
            'message_body'  => $request->message_body,
            'recipients'    => $request->recipients,
            'status'        => $status,
            'scheduled_at'  => $request->action === 'schedule' ? $request->scheduled_at : null,
        ]);

        if ($request->action === 'send') {
            SendMessageJob::dispatch($message);
        }

        return response()->json([
            'status'  => true,
            'message' => "Message {$status} successfully",
            'data'    => $message,
        ], 201);
    }
}
