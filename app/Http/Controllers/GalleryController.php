<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\GalleryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Landing page gallery. Listing and pictures are public; adding, editing, ordering and deleting are admin only.
class GalleryController extends Controller
{
    private const MAX_BYTES = 3 * 1024 * 1024;   // the browser shrinks pictures first, so real uploads are far smaller
    private const MAX_PHOTOS = 60;

    // Public: only photos marked visible, in display order.
    public function index()
    {
        $items = GalleryItem::lite()->where('is_visible', true)->orderBy('position')->orderByDesc('id')->get();
        return response()->json($items->map(fn ($g) => $g->row())->values());
    }

    // Admin: every photo, including hidden ones.
    public function adminIndex()
    {
        $items = GalleryItem::lite()->orderBy('position')->orderByDesc('id')->get();
        return response()->json($items->map(fn ($g) => $g->row())->values());
    }

    public function image($id)
    {
        $g = GalleryItem::find($id);
        if (!$g) {
            abort(404);
        }
        return response(base64_decode($g->image_data), 200, [
            'Content-Type' => $g->mime,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // Turns "data:image/jpeg;base64,...." into ['mime' => ..., 'data' => base64] or an error message.
    private function readImage($dataUrl): array
    {
        if (!is_string($dataUrl) || !preg_match('#^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/=\s]+)$#', $dataUrl, $m)) {
            return ['error' => 'Please choose a JPG, PNG or WebP picture.'];
        }
        $b64 = preg_replace('/\s+/', '', $m[2]);
        $bin = base64_decode($b64, true);
        if ($bin === false || $bin === '') {
            return ['error' => 'That picture could not be read.'];
        }
        if (strlen($bin) > self::MAX_BYTES) {
            return ['error' => 'That picture is too large. Please use one under 3 MB.'];
        }
        $info = @getimagesizefromstring($bin);
        if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return ['error' => 'That file is not a valid picture.'];
        }
        return ['mime' => $info['mime'], 'data' => $b64];
    }

    private function cleanCaption(Request $request): ?string
    {
        $c = trim((string) $request->input('caption', ''));
        return $c === '' ? null : mb_substr($c, 0, 140);
    }

    public function store(Request $request)
    {
        if (GalleryItem::count() >= self::MAX_PHOTOS) {
            return response()->json(['error' => 'The gallery is full (' . self::MAX_PHOTOS . ' photos). Delete one first.'], 422);
        }
        $img = $this->readImage($request->input('image'));
        if (isset($img['error'])) {
            return response()->json(['error' => $img['error']], 422);
        }
        // New photos go to the front, so the newest cut is the big featured one.
        $first = GalleryItem::min('position');
        $g = GalleryItem::create([
            'caption' => $this->cleanCaption($request),
            'mime' => $img['mime'],
            'image_data' => $img['data'],
            'position' => ($first === null ? 0 : (int) $first) - 1,
            'is_visible' => true,
        ]);
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' added gallery photo #' . $g->id);
        return response()->json(GalleryItem::lite()->find($g->id)->row(), 201);
    }

    public function update(Request $request, $id)
    {
        $g = GalleryItem::find($id);
        if (!$g) {
            return response()->json(['error' => 'Photo not found.'], 404);
        }
        $g->caption = $this->cleanCaption($request);
        if ($request->has('visible')) {
            $g->is_visible = filter_var($request->input('visible'), FILTER_VALIDATE_BOOLEAN);
        }
        if ($request->filled('image')) {
            $img = $this->readImage($request->input('image'));
            if (isset($img['error'])) {
                return response()->json(['error' => $img['error']], 422);
            }
            $g->mime = $img['mime'];
            $g->image_data = $img['data'];
        }
        $g->save();
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' edited gallery photo #' . $g->id);
        return response()->json(GalleryItem::lite()->find($g->id)->row());
    }

    public function destroy($id)
    {
        $g = GalleryItem::lite()->find($id);
        if (!$g) {
            return response()->json(['error' => 'Photo not found.'], 404);
        }
        GalleryItem::where('id', $id)->delete();
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' deleted gallery photo #' . $id);
        return response()->json(['ok' => true]);
    }

    // Saves a new order. Body: { ids: [3, 1, 2] } (first = featured).
    public function reorder(Request $request)
    {
        $ids = $request->input('ids');
        if (!is_array($ids)) {
            return response()->json(['error' => 'Nothing to reorder.'], 422);
        }
        foreach (array_values($ids) as $i => $id) {
            GalleryItem::where('id', (int) $id)->update(['position' => $i]);
        }
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' reordered the gallery');
        return response()->json(['ok' => true]);
    }
}
