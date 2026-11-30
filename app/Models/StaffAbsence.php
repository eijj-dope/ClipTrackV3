<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A date a barber is absent. See the staff_absences migration.
class StaffAbsence extends Model
{
    protected $fillable = ['staff_id', 'absent_date', 'reason'];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
