<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Brand extends Model
{
    // biar bisa pake fitur soft delete di model ini
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'logo',
    ];

    // biar slugnya keisi otomatis pas name diisi, slug teh yang buat URL friendly, jadi misal nama brandnya "Brand Keren" nanti slugnya jadi "brand-keren"
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        $this->attributes['slug'] = Str::slug($value);
    }

    public function produks()
    {
        return $this->hasMany(Produk::class,);
    }
}
