<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

// The two login accounts: one admin and one staff. Customers never log in.
class User extends Authenticatable
{
    protected $fillable = ['username', 'email', 'password', 'role', 'full_name', 'staff_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function biometric()
    {
        return $this->hasOne(BiometricProfile::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
