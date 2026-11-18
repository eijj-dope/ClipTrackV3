<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    protected $fillable = ['appointment_id', 'channel', 'recipient', 'event', 'message', 'status', 'error'];
}
