<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\NotificationLog;
use App\Support\Notifier;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

// Admin: see every text and email the system sent, and send a test message.
class NotificationController extends Controller
{
    public function index()
    {
        $items = NotificationLog::orderByDesc('id')->limit(60)->get()->map(fn ($l) => [
            'id' => $l->id,
            'ts' => $l->created_at?->toIso8601String(),
            'channel' => $l->channel,
            'to' => $l->recipient,
            'event' => $l->event,
            'status' => $l->status,
            'message' => $l->message,
            'error' => $l->error,
        ])->values();

        return response()->json([
            'mode' => [
                'sms' => config('clipshop.notify.sms') ? (string) config('clipshop.sms.driver', 'log') : 'off',
                'email' => (string) config('mail.default', 'log'),
                'smsEvents' => (string) config('clipshop.sms.events', 'all'),
            ],
            'items' => $items,
        ]);
    }

    public function test(Request $request)
    {
        $v = Validator::make($request->all(), [
            'channel' => 'required|in:sms,email',
            'to' => 'required|string|max:120',
        ]);
        if ($v->fails()) {
            return response()->json(['error' => 'Choose SMS or email and enter where to send it.'], 422);
        }
        if ($request->channel === 'sms' && !config('clipshop.notify.sms')) {
            return response()->json(['error' => 'Texts (SMS) are turned off for now. Only email is active.'], 422);
        }
        $to = trim($request->to);
        if ($request->channel === 'sms' && !Phone::valid($to)) {
            return response()->json(['error' => 'Enter a valid mobile number, like 0917 123 4567.'], 422);
        }
        if ($request->channel === 'email' && !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['error' => 'Enter a valid email address.'], 422);
        }

        $r = Notifier::test($request->channel, $to);
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' sent a test ' . $request->channel . ' to ' . $to . ' (' . $r['status'] . ')');
        return response()->json($r);
    }
}
