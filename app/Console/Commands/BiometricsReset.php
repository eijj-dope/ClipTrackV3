<?php

namespace App\Console\Commands;

use App\Models\BiometricProfile;
use App\Models\User;
use Illuminate\Console\Command;

// Emergency way back in if someone cannot pass the face/ID check (broken camera, lost ID...).
// Usage: php artisan biometrics:reset admin
class BiometricsReset extends Command
{
    protected $signature = 'biometrics:reset {username : the login name, e.g. admin}';

    protected $description = 'Remove the registered face and ID of an account so it can log in with just a password again';

    public function handle(): int
    {
        $u = User::where('username', strtolower($this->argument('username')))->first();
        if (!$u) {
            $this->error('No account with that username.');
            return self::FAILURE;
        }
        $n = BiometricProfile::where('user_id', $u->id)->delete();
        $this->info($n ? 'Face and ID removed for ' . $u->username . '.' : $u->username . ' had no face or ID registered.');
        return self::SUCCESS;
    }
}
