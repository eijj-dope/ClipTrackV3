<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A staff/admin member's registered face and ID. Everything sensitive is encrypted at rest (see casts).
class BiometricProfile extends Model
{
    protected $fillable = ['user_id', 'face_descriptors', 'id_descriptor', 'id_type', 'id_number', 'id_image', 'enrolled_at'];

    protected $hidden = ['face_descriptors', 'id_descriptor', 'id_number', 'id_image'];

    protected function casts(): array
    {
        return [
            'face_descriptors' => 'encrypted:array',
            'id_descriptor' => 'encrypted:array',
            'id_number' => 'encrypted',
            'id_image' => 'encrypted',
            'enrolled_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Last 4 letters/digits of the ID number (what the person types at login).
    public static function last4(string $number): string
    {
        return strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $number), -4));
    }
}
