<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The system now has exactly two login accounts: one admin and one staff.
// Keeps the first admin and the first staff account, removes every other login account.
// Barbers (the "staff" table, who get assigned to bookings) are NOT touched.
return new class extends Migration
{
    public function up(): void
    {
        $admin = DB::table('users')->where('role', 'admin')->orderBy('id')->first();
        $staff = DB::table('users')->where('role', 'staff')->orderBy('id')->first();

        $keep = array_filter([$admin->id ?? null, $staff->id ?? null]);
        $remove = DB::table('users')->whereNotIn('id', $keep)->pluck('id')->all();

        if ($remove) {
            DB::table('biometric_profiles')->whereIn('user_id', $remove)->delete();
            DB::table('users')->whereIn('id', $remove)->delete();
        }

        // The shared staff account is a front-desk login, not one particular barber.
        if ($staff) {
            DB::table('users')->where('id', $staff->id)->update(['staff_id' => null]);
        }

        // Optional: set the recovery emails from .env (ADMIN_EMAIL / STAFF_EMAIL) so "Forgot password?" works right away.
        if ($admin && env('ADMIN_EMAIL')) {
            DB::table('users')->where('id', $admin->id)->update(['email' => strtolower(trim(env('ADMIN_EMAIL')))]);
        }
        if ($staff && env('STAFF_EMAIL')) {
            DB::table('users')->where('id', $staff->id)->update(['email' => strtolower(trim(env('STAFF_EMAIL')))]);
        }
    }

    public function down(): void
    {
        // Removed accounts cannot be restored.
    }
};
