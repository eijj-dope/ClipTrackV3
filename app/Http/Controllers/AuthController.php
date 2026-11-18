<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BiometricProfile;
use App\Models\User;
use App\Support\FaceMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

// Module 1: login, logout, who am I
class AuthController extends Controller
{
    private function userData($u): array
    {
        return ['id' => $u->id, 'username' => $u->username, 'role' => $u->role, 'name' => $u->full_name, 'staffId' => $u->staff_id];
    }

    // Step 1: username + password.
    // People who registered their face and ID are NOT logged in yet: they must pass the face check and the ID check
    // (faceVerify and idVerify below). The half-finished login is remembered in the session for 5 minutes.
    public function login(Request $request)
    {
        $credentials = [
            'username' => strtolower(trim((string) $request->input('username'))),
            'password' => (string) $request->input('password'),
        ];
        $request->session()->forget('bio_pending');
        if (!Auth::validate($credentials)) {
            return response()->json(['error' => 'Wrong username or password.'], 401);
        }
        $user = User::where('username', $credentials['username'])->first();

        if (config('clipshop.biometric_login') && $user->biometric) {
            $request->session()->put('bio_pending', ['uid' => $user->id, 'stage' => 'face', 'at' => time(), 'tries' => 0]);
            return response()->json(['needsFace' => true, 'name' => $user->full_name]);
        }
        return $this->finishLogin($request, $user);
    }

    private function finishLogin(Request $request, User $user, string $how = '')
    {
        Auth::login($user);
        $request->session()->forget('bio_pending');
        $request->session()->regenerate();
        AuditLog::record($user->full_name, $user->full_name . ' logged in' . $how);
        // Laravel issues a NEW security token at login. Send it so the page can keep saving changes.
        return response()->json($this->userData($user) + ['csrfToken' => csrf_token()]);
    }

    // The half-finished login, if it is still valid for the given step.
    private function pending(Request $request, string $stage): ?array
    {
        $p = $request->session()->get('bio_pending');
        if ($p && time() - ($p['at'] ?? 0) > 300) {
            $request->session()->forget('bio_pending');   // expired
            return null;
        }
        // Wrong step (for example asking for the ID before the face passed): refuse, but keep the login going.
        return ($p && ($p['stage'] ?? '') === $stage) ? $p : null;
    }

    // Counts a wrong try. After 5 the person has to start again from the password.
    private function failTry(Request $request, array $p, User $user, string $what)
    {
        $p['tries']++;
        AuditLog::record($user->full_name, 'Failed ' . $what . ' check for ' . $user->full_name . ' (try ' . $p['tries'] . ')');
        if ($p['tries'] >= 5) {
            $request->session()->forget('bio_pending');
            return response()->json(['error' => 'Too many wrong tries. Please log in again.', 'restart' => true], 429);
        }
        $request->session()->put('bio_pending', $p);
        return null;
    }

    // Step 2: the live face must match the face registered earlier.
    public function faceVerify(Request $request)
    {
        $p = $this->pending($request, 'face');
        if (!$p) {
            return response()->json(['error' => 'Your login timed out. Please log in again.', 'restart' => true], 401);
        }
        $user = User::with('biometric')->find($p['uid']);
        $live = FaceMatcher::parse($request->input('descriptor'));
        if (!$user || !$user->biometric || !$live) {
            return response()->json(['error' => 'No face was read. Please try again.'], 422);
        }
        $dist = FaceMatcher::minDistance($user->biometric->face_descriptors, $live);
        if ($dist > FaceMatcher::FACE_MAX) {
            if ($stop = $this->failTry($request, $p, $user, 'face')) {
                return $stop;
            }
            return response()->json(['error' => 'Your face did not match. Please try again.'], 422);
        }
        $p['stage'] = 'id';
        $p['tries'] = 0;
        $p['live'] = $live;
        $request->session()->put('bio_pending', $p);
        return response()->json(['ok' => true, 'next' => 'id']);
    }

    // Step 3: the ID shown now must be the ID registered earlier (same face on it + same ID number ending),
    // and the face on it must be the person in front of the camera.
    public function idVerify(Request $request)
    {
        $p = $this->pending($request, 'id');
        if (!$p) {
            return response()->json(['error' => 'Your login timed out. Please log in again.', 'restart' => true], 401);
        }
        $user = User::with('biometric')->find($p['uid']);
        $idDesc = FaceMatcher::parse($request->input('idDescriptor'));
        if (!$user || !$user->biometric || !$idDesc) {
            return response()->json(['error' => 'No face was found on the ID. Please try a clearer photo.'], 422);
        }
        $bio = $user->biometric;
        $okSame = FaceMatcher::distance($bio->id_descriptor, $idDesc) <= FaceMatcher::ID_SAME_MAX;
        $okLive = FaceMatcher::distance($p['live'], $idDesc) <= FaceMatcher::FACE_ID_MAX;
        $typed = BiometricProfile::last4((string) $request->input('idLast4'));
        $okNumber = strlen($typed) === 4 && hash_equals(BiometricProfile::last4((string) $bio->id_number), $typed);

        if (!$okSame || !$okLive || !$okNumber) {
            if ($stop = $this->failTry($request, $p, $user, 'ID')) {
                return $stop;
            }
            return response()->json(['error' => 'That ID does not match the one you registered. Please check it and try again.'], 422);
        }
        return $this->finishLogin($request, $user, ' (password, face and ID verified)');
    }

    public function cancelPending(Request $request)
    {
        $request->session()->forget('bio_pending');
        return response()->json(['ok' => true]);
    }

    public function logout(Request $request)
    {
        $u = Auth::user();
        if ($u) {
            AuditLog::record($u->full_name, $u->full_name . ' logged out');
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->json(['ok' => true]);
    }

    // Logged-in user changes their own password.
    public function changePassword(Request $request)
    {
        $v = Validator::make($request->all(), [
            'current' => 'required|string',
            'password' => 'required|string|min:6|max:100',
        ]);
        if ($v->fails()) {
            return response()->json(['error' => $v->errors()->first()], 422);
        }
        $u = Auth::user();
        if (!Hash::check($request->current, $u->password)) {
            return response()->json(['error' => 'Your current password is incorrect.'], 422);
        }
        $u->password = $request->password; // hashed automatically by the User model
        $u->save();
        AuditLog::record($u->full_name, $u->full_name . ' changed their password');
        return response()->json(['ok' => true]);
    }

    public function me()
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'Not logged in.'], 401);
        }
        return response()->json($this->userData(Auth::user()) + ['csrfToken' => csrf_token()]);
    }
}
