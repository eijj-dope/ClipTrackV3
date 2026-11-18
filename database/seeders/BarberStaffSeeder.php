<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class BarberStaffSeeder extends Seeder
{
    public function run(): void
    {
        $barbers = [
            [
                'username' => 'marcus',
                'name'     => 'Marcus Vance',
                'email'    => 'marcus@cliptopbarbers.com',
                'role'     => 'barber',
            ],
            [
                'username' => 'julian',
                'name'     => 'Julian Cruz',
                'email'    => 'julian@cliptopbarbers.com',
                'role'     => 'barber',
            ],
            [
                'username' => 'dante',
                'name'     => 'Dante Reyes',
                'email'    => 'dante@cliptopbarbers.com',
                'role'     => 'barber',
            ],
        ];

        foreach ($barbers as $barberData) {
            // Check if user table relies on username or email
            $lookupKey = Schema::hasColumn('users', 'username')
                ? ['username' => $barberData['username']]
                : ['email' => $barberData['email']];

            $updateData = [
                'name'     => $barberData['name'],
                'password' => Hash::make('BarberPass2026!'),
                'role'     => $barberData['role'],
            ];

            if (Schema::hasColumn('users', 'email')) {
                $updateData['email'] = $barberData['email'];
            }
            if (Schema::hasColumn('users', 'username')) {
                $updateData['username'] = $barberData['username'];
            }

            User::updateOrCreate($lookupKey, $updateData);
        }
    }
}