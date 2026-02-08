<?php

// PromoCode modelnya, biar bisa diakses di PromoCodeResource
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// biar bisa pake fitur soft delete di model ini
class PromoCode extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'discount_amount',
    ];
}
