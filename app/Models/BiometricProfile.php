<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A staff/admin member's registered ID. The face and ID are checked by ID Analyzer (see App\Support\IdAnalyzer).
// Everything sensitive here is encrypted at rest (see casts). No selfie is kept.
class BiometricProfile extends Model
{
    protected $fillable = ['user_id', 'provider', 'face_descriptors', 'id_descriptor', 'id_type', 'id_number', 'id_image', 'enrolled_at'];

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

    // False for a face registered with an older system (our own face prints, before ID Analyzer): it cannot be used any more
    // and the person has to register again. Until then they log in with the password only.
    public function isCurrent(): bool
    {
        return $this->provider === 'idanalyzer';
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
