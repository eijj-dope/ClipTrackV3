<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

// Module 1: activity log (admin only, see routes/web.php). Called "audit log" inside the code.
class AuditController extends Controller
{
    public function index()
    {
        return response()->json(
            AuditLog::orderByDesc('id')->limit(100)->get()->map(fn ($l) => [
                'id' => $l->id,
                'ts' => $l->created_at?->toIso8601String(),
                'user' => $l->actor,
                'text' => $l->action_text,
            ])->values()
        );
    }

    // Activity log with filters: ?from=&to=&actor=&type=&q=   (newest first, at most 300 rows)
    public function search(Request $request)
    {
        $v = Validator::make($request->query(), [
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'actor' => 'nullable|string|max:100',
            'type' => 'nullable|string|in:' . implode(',', array_keys(AuditLog::TYPES)),
            'q' => 'nullable|string|max:60',
        ]);
        if ($v->fails()) {
            return response()->json(['error' => 'One of the filters is not valid.'], 422);
        }
        if ($request->filled('from') && $request->filled('to') && $request->query('from') > $request->query('to')) {
            return response()->json(['error' => 'The start date must be before the end date.'], 422);
        }

        $like = fn ($t) => '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $t) . '%';
        $rows = AuditLog::query()
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', Carbon::parse($request->query('from'))->startOfDay()))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', Carbon::parse($request->query('to'))->endOfDay()))
            ->when($request->filled('actor'), fn ($q) => $q->where('actor', $request->query('actor')))
            ->when($request->filled('q'), fn ($q) => $q->where('action_text', 'like', $like(trim($request->query('q')))))
            ->orderByDesc('id')->limit(2000)->get();

        if ($request->filled('type')) {
            $rows = $rows->filter(fn ($l) => AuditLog::typeOf((string) $l->action_text) === $request->query('type'))->values();
        }
        $total = $rows->count();

        return response()->json([
            'total' => $total,
            'items' => $rows->take(300)->map(fn ($l) => [
                'id' => $l->id,
                'ts' => $l->created_at?->toIso8601String(),
                'user' => $l->actor,
                'text' => $l->action_text,
                'type' => AuditLog::typeOf((string) $l->action_text),
            ])->values(),
            'actors' => AuditLog::query()->distinct()->orderBy('actor')->pluck('actor')->values(),
            'types' => AuditLog::TYPES,
        ]);
    }
}
