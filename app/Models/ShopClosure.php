<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A date the shop is closed. See the shop_closures migration.
class ShopClosure extends Model
{
    protected $fillable = ['closed_date', 'reason'];
}
