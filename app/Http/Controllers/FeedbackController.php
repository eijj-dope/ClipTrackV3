<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Feedback;
use App\Models\FeedbackRequest;
use App\Models\Service;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Client feedback.
//   Public:  the page behind the link in the email (show / submit) and the list shown on the landing page.
//   Admin:   see everything, remove inappropriate feedback from the website (or delete it). Nobody can edit what a client wrote.
class FeedbackController extends Controller
{
    // Plain text only: no tags, no control characters, single spaces.
    private function clean($s, int $max): string
    {
        $s = strip_tags((string) $s);
        $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s);
        $s = trim(preg_replace('/\s+/u', ' ', $s));
        return mb_substr($s, 0, $max);
    }

    private function defaultName(string $full): string
    {
        $p = preg_split('/\s+/', trim($full));
        $first = $p[0] ?? 'Customer';
        return count($p) > 1 ? $first . ' ' . mb_strtoupper(mb_substr(end($p), 0, 1)) . '.' : $first;
    }

    /* ---------------- public ---------------- */

    // Landing page: the average, and the written feedback that is allowed to be shown.
    public function publicList()
    {
        $shown = Feedback::whereNull('hidden_at');
        $count = (clone $shown)->count();
        $avg = $count ? round((clone $shown)->avg('rating'), 1) : 0;
        $services = Service::pluck('name', 'id');
        $items = (clone $shown)->where('is_public', true)->whereNotNull('comment')->where('comment', '!=', '')
            ->orderByDesc('created_at')->orderByDesc('id')->limit(60)->get()
            ->map(fn ($f) => [
                'rating' => $f->rating,
                'comment' => $f->comment,
                'name' => $f->display_name ?: 'Customer',
                'service' => $services[$f->service_id] ?? '',
                'date' => $f->created_at->format('M Y'),
            ])->values();
        return response()->json(['average' => $avg, 'count' => $count, 'items' => $items]);
    }

    private function findRequest(string $token)
    {
        return FeedbackRequest::where('token', $token)->first();
    }

    // The page behind the link in the email: what visit is this about?
    public function show($token)
    {
        $req = $this->findRequest($token);
        $a = $req ? Appointment::with(['client', 'service', 'staff'])->find($req->appointment_id) : null;
        if (!$a) {
            return response()->json(['error' => 'This feedback link is not valid.'], 404);
        }
        $done = Feedback::where('appointment_id', $a->id)->exists();
        if (!$done && $req->created_at->lt(now()->subDays(FeedbackRequest::VALID_DAYS))) {
            return response()->json(['error' => 'This feedback link has expired.'], 410);
        }
        return response()->json([
            'shop' => config('clipshop.name'),
            'service' => $a->service->name ?? 'your visit',
            'barber' => $a->staff->name ?? '',
            'date' => Carbon::parse($a->appt_date)->format('D, M j'),
            'firstName' => explode(' ', trim((string) $a->client->name))[0],
            'defaultName' => $this->defaultName((string) $a->client->name),
            'done' => $done,
        ]);
    }

    public function submit(Request $request, $token)
    {
        $req = $this->findRequest($token);
        $a = $req ? Appointment::with(['client'])->find($req->appointment_id) : null;
        if (!$a) {
            return response()->json(['error' => 'This feedback link is not valid.'], 404);
        }
        if (Feedback::where('appointment_id', $a->id)->exists()) {
            return response()->json(['error' => 'You already sent your feedback. Thank you!'], 409);
        }
        if ($req->created_at->lt(now()->subDays(FeedbackRequest::VALID_DAYS))) {
            return response()->json(['error' => 'This feedback link has expired.'], 410);
        }

        $rating = $request->input('rating');
        if (!is_numeric($rating) || (int) $rating != $rating || $rating < 1 || $rating > 5) {
            return response()->json(['error' => 'Please choose a rating from 1 to 5 stars.'], 422);
        }
        $comment = $this->clean($request->input('comment'), 500);
        if (mb_strlen((string) $request->input('comment')) > 2000) {
            return response()->json(['error' => 'Your message is too long.'], 422);
        }
        $name = $this->clean($request->input('name'), 40) ?: $this->defaultName((string) $a->client->name);
        $share = filter_var($request->input('share', true), FILTER_VALIDATE_BOOLEAN);

        Feedback::create([
            'appointment_id' => $a->id,
            'rating' => (int) $rating,
            'comment' => $comment !== '' ? $comment : null,
            'display_name' => $name,
            'is_public' => $share,
            'service_id' => $a->service_id,
            'staff_id' => $a->staff_id,
        ]);
        return response()->json(['ok' => true], 201);
    }

    /* ---------------- admin ---------------- */

    public function manage()
    {
        $services = Service::pluck('name', 'id');
        $staff = Staff::pluck('name', 'id');
        $rows = Feedback::with('appointment.client')->orderByDesc('created_at')->orderByDesc('id')->limit(500)->get();
        $items = $rows->map(fn ($f) => [
            'id' => $f->id,
            'rating' => $f->rating,
            'comment' => (string) $f->comment,
            'name' => $f->display_name ?: 'Customer',
            'client' => $f->appointment->client->name ?? 'Unknown',
            'service' => $services[$f->service_id] ?? '',
            'barber' => $staff[$f->staff_id] ?? '',
            'visit' => $f->appointment->appt_date ?? '',
            'sent' => $f->created_at->toIso8601String(),
            'removed' => $f->hidden_at !== null,
            'private' => !$f->is_public,
        ])->values();

        $visible = Feedback::whereNull('hidden_at');
        $received = Feedback::count();
        $requests = FeedbackRequest::count();
        // Response rate = emailed requests that got an answer (never above 100%)
        $answered = FeedbackRequest::whereIn('appointment_id', Feedback::select('appointment_id'))->count();
        return response()->json([
            'stats' => [
                'average' => (clone $visible)->count() ? round((clone $visible)->avg('rating'), 1) : 0,
                'received' => $received,
                'removed' => Feedback::whereNotNull('hidden_at')->count(),
                'requests' => $requests,
                'responseRate' => $requests ? (int) round($answered / $requests * 100) : 0,
            ],
            'items' => $items,
        ]);
    }

    private function change(int $id, callable $fn, string $what)
    {
        $f = Feedback::find($id);
        if (!$f) {
            return response()->json(['error' => 'Feedback not found.'], 404);
        }
        $fn($f);
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' ' . $what . ' (feedback #' . $id . ')');
        return response()->json(['ok' => true]);
    }

    // Takes it off the website (the client's words are not changed, and it can be put back).
    public function hide($id)
    {
        return $this->change((int) $id, fn ($f) => $f->forceFill(['hidden_at' => now()])->save(), 'removed feedback from the website');
    }

    public function restore($id)
    {
        return $this->change((int) $id, fn ($f) => $f->forceFill(['hidden_at' => null])->save(), 'put feedback back on the website');
    }

    public function destroy($id)
    {
        return $this->change((int) $id, fn ($f) => $f->delete(), 'deleted feedback');
    }
}
