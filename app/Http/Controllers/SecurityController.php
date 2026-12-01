<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BiometricProfile;
use App\Models\User;
use App\Support\IdAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

// "Face and ID" page: staff and admin register (or remove) their ID.
// The selfie and the ID photo are checked by ID Analyzer (App\Support\IdAnalyzer). The checks at login live in AuthController.
class SecurityController extends Controller
{
    // Government-issued IDs only: ID Analyzer reads and authenticates official documents, so school and company IDs would always be refused.
    public const ID_TYPES = [
        'philsys' => 'National ID (PhilSys)',
        'drivers' => "Driver's license",
        'passport' => 'Passport',
        'umid' => 'UMID',
        'other' => 'Other government ID',
    ];

    private function statusFor(?BiometricProfile $p): array
    {
        if (!$p || !$p->isCurrent()) {
            // 'outdated' = registered with the older face system (before ID Analyzer), must be registered again
            return ['enrolled' => false, 'outdated' => (bool) $p, 'idTypes' => self::ID_TYPES, 'enabled' => (bool) config('clipshop.biometric_login')];
        }
        return [
            'enrolled' => true,
            'idType' => self::ID_TYPES[$p->id_type] ?? $p->id_type,
            'idLast4' => BiometricProfile::last4((string) $p->id_number),
            'enrolledAt' => optional($p->enrolled_at)->toIso8601String(),
            'idTypes' => self::ID_TYPES,
            'enabled' => (bool) config('clipshop.biometric_login'),
        ];
    }

    private function passwordOk(Request $request): bool
    {
        return Hash::check((string) $request->input('password'), Auth::user()->password);
    }

    public function status()
    {
        return response()->json($this->statusFor(Auth::user()->biometric));
    }

    public function enroll(Request $request)
    {
        $user = Auth::user();
        if (!$this->passwordOk($request)) {
            return response()->json(['error' => 'Your password is incorrect.'], 422);
        }
        if (!filter_var($request->input('consent'), FILTER_VALIDATE_BOOLEAN)) {
            return response()->json(['error' => 'Please tick the consent box first.'], 422);
        }

        $idType = (string) $request->input('idType');
        if (!isset(self::ID_TYPES[$idType])) {
            return response()->json(['error' => 'Please choose the type of ID.'], 422);
        }
        $idNumber = trim((string) $request->input('idNumber'));
        if (!preg_match('/^[A-Za-z0-9\- ]{4,30}$/', $idNumber)) {
            return response()->json(['error' => 'Please type the ID number (4 to 30 letters or digits).'], 422);
        }

        // The selfie (live camera photo) and the ID photo. The browser shrinks both first.
        $selfie = (string) $request->input('selfie');
        $dataUrl = (string) $request->input('idImage');
        if (!IdAnalyzer::cleanImage($selfie, 1500000)) {
            return response()->json(['error' => 'The selfie could not be read. Please take it again.'], 422);
        }
        if (!IdAnalyzer::cleanImage($dataUrl)) {
            return response()->json(['error' => 'Please use a JPG or PNG photo of the ID that is not too large.'], 422);
        }
        // Only a small copy of the ID photo is kept (the full-size one is only used for the check): a big one would not fit in the database packet limit.
        $thumb = (string) $request->input('idThumb');
        if (!IdAnalyzer::cleanImage($thumb, 450000)) {
            return response()->json(['error' => 'Please take or upload the ID photo again.'], 422);
        }

        // ID Analyzer: is the ID genuine, and is the selfie the person on it?
        $r = IdAnalyzer::verify($dataUrl, $selfie);
        if ($r['unavailable']) {
            return response()->json(['error' => $r['message']], 503);
        }
        if (!$r['ok']) {
            AuditLog::record($user->full_name, 'Face and ID registration refused for ' . $user->full_name . ($r['codes'] ? ' (' . implode(', ', array_slice($r['codes'], 0, 6)) . ')' : ''));
            return response()->json(['error' => $r['message']], 422);
        }
        // The number typed must be the number on the ID (when ID Analyzer could read it), so login compares the same thing later.
        if ($r['docNumber'] !== null && BiometricProfile::last4($r['docNumber']) !== BiometricProfile::last4($idNumber)) {
            return response()->json(['error' => 'The ID number you typed does not match the ID. The number we read on it ends in ' . BiometricProfile::last4($r['docNumber']) . '. Please check it.'], 422);
        }

        BiometricProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'provider' => 'idanalyzer',
                'face_descriptors' => null,
                'id_descriptor' => null,
                'id_type' => $idType,
                'id_number' => $idNumber,
                'id_image' => $thumb,
                'enrolled_at' => now(),
            ]
        );
        AuditLog::record($user->full_name, $user->full_name . ' registered their face and ID');
        return response()->json($this->statusFor($user->fresh()->biometric));
    }

    // Remove my own face and ID
    public function destroy(Request $request)
    {
        $user = Auth::user();
        if (!$this->passwordOk($request)) {
            return response()->json(['error' => 'Your password is incorrect.'], 422);
        }
        BiometricProfile::where('user_id', $user->id)->delete();
        AuditLog::record($user->full_name, $user->full_name . ' removed their face and ID');
        return response()->json($this->statusFor(null));
    }

    // Shows a person their own registered ID photo (nobody else can see it, not even the admin).
    public function idImage()
    {
        $p = Auth::user()->biometric;
        if (!$p || !preg_match('#^data:(image/(?:jpeg|png));base64,(.+)$#s', (string) $p->id_image, $m)) {
            abort(404);
        }
        return response(base64_decode($m[2]), 200, [
            'Content-Type' => $m[1],
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // Admin: who has registered, and who has not
    public function accounts()
    {
        $reg = BiometricProfile::query()->pluck('enrolled_at', 'user_id');
        $rows = User::orderBy('role')->orderBy('full_name')->get()->map(fn ($u) => [
            'id' => $u->id,
            'name' => $u->full_name,
            'username' => $u->username,
            'role' => $u->role,
            'enrolled' => $reg->has($u->id),
            'enrolledAt' => optional($reg->get($u->id))->toIso8601String(),
        ]);
        return response()->json($rows->values());
    }

    // Admin: clear someone's face and ID (lost phone, new look, broken camera...). They can register again after logging in with their password.
    public function reset($id)
    {
        $u = User::find($id);
        if (!$u) {
            return response()->json(['error' => 'Account not found.'], 404);
        }
        BiometricProfile::where('user_id', $u->id)->delete();
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' reset the face and ID of ' . $u->full_name);
        return response()->json(['ok' => true]);
    }
}
