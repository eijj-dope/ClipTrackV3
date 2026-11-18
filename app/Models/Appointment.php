<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = ['client_id', 'service_id', 'staff_id', 'appt_date', 'appt_time', 'status', 'source', 'reminder_sent_at'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    // Sales = completed visits. The price is saved the moment a visit becomes "completed" (so later price changes do
    // not rewrite old sales) and cleared again if the visit is moved back to another status.
    protected static function booted(): void
    {
        static::saving(function (Appointment $a) {
            if ($a->status === 'completed') {
                if ($a->price === null) {
                    $a->price = Service::whereKey($a->service_id)->value('price');
                }
            } else {
                $a->price = null;
            }
        });
    }

    public function feedback()
    {
        return $this->hasOne(Feedback::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
