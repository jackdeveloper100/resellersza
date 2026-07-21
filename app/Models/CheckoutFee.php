<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckoutFee extends Model
{
    protected $fillable = ['label', 'amount'];
}
