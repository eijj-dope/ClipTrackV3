<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetMail;
use App\Mail\SecurityAlertMail;
use App\Models\AuditLog;
use App\Models\BiometricProfile;
use App\Models\User;
use App\Support\IdAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

// Module 1: login, logout, who am I, forgot / reset password
class AuthController extends Controller
{
    private function userData($u): array
    {
        return [
            'id' => $u->id, 'username' => $u->username, 'role' => $u->role, 'name' => $u->full_name, 'email' => $u->email, 'staffId' => $u->staff_id,
            // true while the account still has a starter password from the seeder: the page nags until it is changed
            'defaultPassword' => Hash::check('admin123', $u->password) || Hash::check('staff123', $u->password),
        ];
    }

    // Basic password rule for new passwords: 8+ characters with at least one letter and one number.
    private function weakPassword(string $p): ?string
    {
        if (strlen($p) < 8 || !preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
            return 'Use at least 8 characters, with at least one letter and one number.';
        }
        return null;
    }

    // Tells the account's recovery email that something changed (best effort, never breaks the request).
    private function alert(?string $to, string $name, string $what): void
    {
        if (!$to) {
            return;
        }
        try {
            Mail::to($to)->send(new SecurityAlertMail($name, $what));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // Step 1: username + password.
    // People who registered their face and ID are NOT logged in yet: they must pass the selfie + ID check
    // (verify below, done by ID Analyzer). The half-finished login is remembered in the session for 5 minutes.
    public function login(Request $request)
    {
        $credentials = [
            'username' => strtolower(trim((string) $request->input('username'))),
            'password' => (string) $request->input('password'),
        ];
        $request->session()->forget('bio_pending');

        // Lockout: 5 wrong passwords for the same username from the same device = locked for 15 minutes.
        $lockKey = 'login:' . $credentials['username'] . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($lockKey, 5)) {
            $mins = max(1, (int) ceil(RateLimiter::availableIn($lockKey) / 60));
            return response()->json(['error' => 'Too many wrong tries. Please wait ' . $mins . ' minute' . ($mins === 1 ? '' : 's') . ' and try again, or use "Forgot password?".', 'locked' => true], 429);
        }
        if (!Auth::validate($credentials)) {
            RateLimiter::hit($lockKey, 900);
            $left = max(0, 5 - RateLimiter::attempts($lockKey));
            if ($left === 0 && ($u = User::where('username', $credentials['username'])->first())) {
                AuditLog::record($u->full_name, 'Login for ' . $u->full_name . ' locked for 15 minutes after 5 wrong passwords');
            }
            return response()->json(['error' => 'Wrong username or password.' . ($left > 0 && $left <= 2 ? ' ' . $left . ' ' . ($left === 1 ? 'try' : 'tries') . ' left before the login is locked for 15 minutes.' : '')], 401);
        }
        RateLimiter::clear($lockKey);
        $user = User::where('username', $credentials['username'])->first();

        if (config('clipshop.biometric_login') && $user->biometric && $user->biometric->isCurrent()) {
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
    private function failTry(Request $request, array $p, User $user, string $what, string $detail = '')
    {
        $p['tries']++;
        AuditLog::record($user->full_name, 'Failed ' . $what . ' check for ' . $user->full_name . ' (try ' . $p['tries'] . ')' . $detail);
        if ($p['tries'] >= 5) {
            $request->session()->forget('bio_pending');
            return response()->json(['error' => 'Too many wrong tries. Please log in again.', 'restart' => true], 429);
        }
        $request->session()->put('bio_pending', $p);
        return null;
    }

    // Steps 2 and 3 together: the live selfie (step 2) and the ID shown now (step 3) are sent to ID Analyzer, which checks
    // that the ID is a real document, and that the selfie is a live person who is the one on the ID.
    // Then the ID must be the one registered earlier (same last 4 characters of the ID number).
    // The login stays at stage "face" until everything passes, so the person can retake the selfie or the ID photo.
    public function verify(Request $request)
    {
        $p = $this->pending($request, 'face');
        if (!$p) {
            return response()->json(['error' => 'Your login timed out. Please log in again.', 'restart' => true], 401);
        }
        $user = User::with('biometric')->find($p['uid']);
        if (!$user || !$user->biometric || !$user->biometric->isCurrent()) {
            return response()->json(['error' => 'Your login timed out. Please log in again.', 'restart' => true], 401);
        }
        $bio = $user->biometric;
        $selfie = (string) $request->input('selfie');
        $idImage = (string) $request->input('idImage');
        $typed = BiometricProfile::last4((string) $request->input('idLast4'));
        if (strlen($typed) !== 4) {
            return response()->json(['error' => 'Please type the last 4 letters or digits of the ID number.'], 422);
        }
        $mismatch = 'That ID does not match the one you registered. Please check it and try again.';

        // Wrong ending: refuse before spending an ID Analyzer check.
        $stored = BiometricProfile::last4((string) $bio->id_number);
        if (!hash_equals($stored, $typed)) {
            if ($stop = $this->failTry($request, $p, $user, 'ID')) {
                return $stop;
            }
            return response()->json(['error' => $mismatch], 422);
        }

        $r = IdAnalyzer::verify($idImage, $selfie);
        if ($r['unavailable']) {
            // The service is down or not set up: not the person's fault, so it does not count as a wrong try.
            return response()->json(['error' => $r['message']], 503);
        }
        $okNumber = $r['docNumber'] === null || hash_equals($stored, BiometricProfile::last4($r['docNumber']));
        if (!$r['ok'] || !$okNumber) {
            $detail = $r['codes'] ? ' [' . implode(', ', array_slice($r['codes'], 0, 6)) . ']' : '';
            if ($stop = $this->failTry($request, $p, $user, $r['ok'] ? 'ID number' : 'face and ID', $detail)) {
                return $stop;
            }
            return response()->json(['error' => $r['ok'] ? $mismatch : $r['message']], 422);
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
            'password' => 'required|string|max:100',
        ]);
        if ($v->fails()) {
            return response()->json(['error' => $v->errors()->first()], 422);
        }
        if ($weak = $this->weakPassword((string) $request->password)) {
            return response()->json(['error' => $weak], 422);
        }
        $u = Auth::user();
        if (!Hash::check($request->current, $u->password)) {
            return response()->json(['error' => 'Your current password is incorrect.'], 422);
        }
        $u->password = $request->password; // hashed automatically by the User model
        $u->save();
        AuditLog::record($u->full_name, $u->full_name . ' changed their password');
        $this->alert($u->email, $u->full_name, 'the password of your ClipTrack account was changed.');
        return response()->json(['ok' => true]);
    }

    /* ---------- Forgot password ---------- */

    private const RESET_MINUTES = 60;

    // Step 1: "Forgot password?" - username or recovery email in, one-time link out (by email).
    // The answer is always the same, so nobody can use this form to find out which usernames or emails exist.
    public function forgot(Request $request)
    {
        $id = strtolower(trim((string) $request->input('identifier')));
        if ($id === '') {
            return response()->json(['error' => 'Enter your username or recovery email.'], 422);
        }

        $user = User::where('username', $id)->orWhere('email', $id)->first();
        if ($user && $user->email) {
            $token = Str::random(40);
            DB::table('account_password_resets')->where('user_id', $user->id)->delete();   // only the newest link works
            DB::table('account_password_resets')->insert([
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(self::RESET_MINUTES),
                'created_at' => now(),
            ]);
            try {
                Mail::to($user->email)->send(new PasswordResetMail($user->full_name, url('/reset-password/' . $token), self::RESET_MINUTES));
                AuditLog::record($user->full_name, 'Password reset link requested for ' . $user->full_name);
            } catch (\Throwable $e) {
                report($e);   // the person still sees the normal answer; the error is in storage/logs/laravel.log
            }
        }
        return response()->json(['ok' => true, 'message' => 'If that account has a recovery email, a reset link is on its way. It expires in ' . self::RESET_MINUTES . ' minutes.']);
    }

    private function resetRow(string $token)
    {
        if (!preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return null;
        }
        return DB::table('account_password_resets')
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->first();
    }

    // Step 2a: does this link still work? (the page asks before it shows the new-password form)
    public function resetCheck($token)
    {
        $row = $this->resetRow((string) $token);
        $user = $row ? User::find($row->user_id) : null;
        if (!$user) {
            return response()->json(['error' => 'This reset link has expired or was already used. Please ask for a new one.'], 410);
        }
        return response()->json(['ok' => true, 'name' => $user->full_name]);
    }

    // Step 2b: choose the new password.
    public function reset(Request $request)
    {
        $v = Validator::make($request->all(), [
            'token' => 'required|string',
            'password' => 'required|string|max:100',
        ]);
        if ($v->fails()) {
            return response()->json(['error' => $v->errors()->first()], 422);
        }
        if ($weak = $this->weakPassword((string) $request->password)) {
            return response()->json(['error' => $weak], 422);
        }
        $row = $this->resetRow((string) $request->token);
        $user = $row ? User::find($row->user_id) : null;
        if (!$user) {
            return response()->json(['error' => 'This reset link has expired or was already used. Please ask for a new one.'], 410);
        }
        $user->password = $request->password;   // hashed automatically by the User model
        $user->save();
        DB::table('account_password_resets')->where('user_id', $user->id)->delete();   // the link works only once
        AuditLog::record($user->full_name, $user->full_name . ' reset their password with the email link');
        $this->alert($user->email, $user->full_name, 'the password of your ClipTrack account was reset with the "Forgot password?" link.');
        return response()->json(['ok' => true]);
    }

    // Logged-in user sets or changes their recovery email (needs the current password).
    public function changeEmail(Request $request)
    {
        $u = Auth::user();
        $v = Validator::make($request->all(), [
            'email' => 'required|email|max:120|unique:users,email,' . $u->id,
            'current' => 'required|string',
        ]);
        if ($v->fails()) {
            return response()->json(['error' => $v->errors()->first()], 422);
        }
        if (!Hash::check($request->current, $u->password)) {
            return response()->json(['error' => 'Your current password is incorrect.'], 422);
        }
        $old = $u->email;
        $u->email = strtolower(trim($request->email));
        $u->save();
        if ($old && $old !== $u->email) {
            $this->alert($old, $u->full_name, 'the recovery email of your ClipTrack account was changed to ' . $u->email . '.');
        }
        AuditLog::record($u->full_name, $u->full_name . ' updated their recovery email');
        return response()->json(['ok' => true, 'email' => $u->email]);
    }

    public function me()
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'Not logged in.'], 401);
        }
        return response()->json($this->userData(Auth::user()) + ['csrfToken' => csrf_token()]);
    }
}
