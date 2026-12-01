<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BiometricProfile;
use App\Models\User;
use App\Support\FaceMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

// "Face and ID" page: staff and admin register (or remove) their face and ID.
// The checks at login live in AuthController.
class SecurityController extends Controller
{
    public const ID_TYPES = [
        'philsys' => 'National ID (PhilSys)',
        'drivers' => "Driver's license",
        'passport' => 'Passport',
        'umid' => 'UMID',
        'school' => 'School ID',
        'company' => 'Company ID',
        'other' => 'Other government ID',
    ];

    private function statusFor(?BiometricProfile $p): array
    {
        if (!$p || !$p->isCurrent()) {
            // 'outdated' = registered with the older face system, must be registered again
            return ['enrolled' => false, 'outdated' => (bool) $p, 'idTypes' => self::ID_TYPES, 'enabled' => (bool) config('clipshop.biometric_login')];
        }
        return [
            'enrolled' => true,
            'idType' => self::ID_TYPES[$p->id_type] ?? $p->id_type,
            'idLast4' => BiometricProfile::last4((string) $p->id_number),
            'faceSamples' => count($p->face_descriptors ?? []),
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

        // Face prints from the live scan (3 to 5 of them)
        $rawFaces = $request->input('faces');
        if (!is_array($rawFaces) || count($rawFaces) < 3 || count($rawFaces) > 5) {
            return response()->json(['error' => 'The face scan was not complete. Please scan again.'], 422);
        }
        $faces = [];
        foreach ($rawFaces as $f) {
            $p = FaceMatcher::parse($f);
            if (!$p) {
                return response()->json(['error' => 'The face scan was not valid. Please scan again.'], 422);
            }
            $faces[] = $p;
        }
        // All scans must be the same person
        foreach ($faces as $i => $a) {
            foreach ($faces as $j => $b) {
                if ($j > $i && FaceMatcher::similarity($a, $b) < 0.60) {
                    return response()->json(['error' => 'The face scans did not look like the same person. Please scan again.'], 422);
                }
            }
        }

        // The face on the ID
        $idDesc = FaceMatcher::parse($request->input('idDescriptor'));
        if (!$idDesc) {
            return response()->json(['error' => 'No face was found on the ID photo. Please upload a clearer photo.'], 422);
        }
        if (FaceMatcher::maxSimilarity($faces, $idDesc) < FaceMatcher::faceIdMin()) {
            return response()->json(['error' => 'The face on the ID does not match the face you scanned. Please use your own ID.'], 422);
        }

        $idType = (string) $request->input('idType');
        if (!isset(self::ID_TYPES[$idType])) {
            return response()->json(['error' => 'Please choose the type of ID.'], 422);
        }
        $idNumber = trim((string) $request->input('idNumber'));
        if (!preg_match('/^[A-Za-z0-9\- ]{4,30}$/', $idNumber)) {
            return response()->json(['error' => 'Please type the ID number (4 to 30 letters or digits).'], 422);
        }

        // The ID photo itself (the browser shrinks it first)
        $dataUrl = (string) $request->input('idImage');
        if (!preg_match('#^data:image/(?:jpeg|png);base64,([A-Za-z0-9+/=\s]+)$#', $dataUrl, $m)) {
            return response()->json(['error' => 'Please upload a JPG or PNG photo of the ID.'], 422);
        }
        $bin = base64_decode(preg_replace('/\s+/', '', $m[1]), true);
        if ($bin === false || strlen($bin) > 2 * 1024 * 1024 || !@getimagesizefromstring($bin)) {
            return response()->json(['error' => 'That ID photo could not be read or is too large.'], 422);
        }

        BiometricProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'face_descriptors' => $faces,
                'id_descriptor' => $idDesc,
                'id_type' => $idType,
                'id_number' => $idNumber,
                'id_image' => $dataUrl,
                'enrolled_at' => now(),
            ]
        );
        AuditLog::record($user->full_name, $user->full_name . ' registered their face and ID');
        return response()->json($this->statusFor($user->fresh()->biometric));
    }

    // "Test my face scan": how well a live scan matches the registered face (nothing is saved, nobody is logged in or out).
    public function test(Request $request)
    {
        $bio = Auth::user()->biometric;
        if (!$bio || !$bio->isCurrent()) {
            return response()->json(['error' => 'Register your face first.'], 422);
        }
        $live = FaceMatcher::parse($request->input('descriptor'));
        if (!$live) {
            return response()->json(['error' => 'No face was read. Please try again.'], 422);
        }
        $sim = FaceMatcher::maxSimilarity($bio->face_descriptors, $live);
        return response()->json(['similarity' => $sim, 'needed' => FaceMatcher::faceMin(), 'passed' => $sim >= FaceMatcher::faceMin()]);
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
