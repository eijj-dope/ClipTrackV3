<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// What a client wrote after their visit. Nobody can edit it (not even the admin); the admin can only
// remove it from the website (hidden_at) or delete it.
class Feedback extends Model
{
    protected $table = 'feedback';

    protected $fillable = ['appointment_id', 'rating', 'comment', 'display_name', 'is_public', 'hidden_at', 'service_id', 'staff_id'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'hidden_at' => 'datetime', 'rating' => 'integer'];
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
