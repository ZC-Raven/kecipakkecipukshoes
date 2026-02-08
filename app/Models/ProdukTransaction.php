<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProdukTransaction extends Model
{
    use HasFactory, SoftDeletes;

    // inimah yang ada di tabel produk_transactions yang ada di database
    protected $fillable = [
        'name',
        'phone',
        'email',
        'booking_trx_id',
        'city',
        'post_code',
        'address',
        'quantity',
        'sub_total_amount',
        'grand_total_amount',
        'discount_amount',
        'is_paid',
        'produk_id',
        'shoe_size',
        'promo_size',
        'promo_code_id',
        'proof',
    ];

    // biar is_paid itu dianggep boolean, boolean itu buat tau nilai ini teh true atau false
    protected $casts = [
        'is_paid' => 'boolean',
    ];

    protected static function booted()
    {
       
        // buat booking_trx_id unik saat pembuatan transaksi
        static::creating(function ($trx) {
            $trx->booking_trx_id =
                'TRX-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        });

        
        // pemotongan stok saat transaksi dibuat, jadi stok produk bakal berkurang sesuai quantity yang dibeli
        static::created(function ($trx) {
            // cek dulu apakah produk ada dan quantitynya lebih dari 0
            if (! $trx->produk || $trx->quantity <= 0) {
                return;
            }

            if ($trx->produk->stock < $trx->quantity) {
                throw new \Exception('Stok produk tidak mencukupi');
            }

            $trx->produk->decrement('stock', $trx->quantity);
        });

        
        // stok kembali saat transaksi dihapus tetapi hanya yang statusnya belum dibayar (force delete)
        static::forceDeleted(function ($trx) {
            if ($trx->is_paid === false) {
                if ($trx->produk && $trx->quantity > 0) {
                    $trx->produk->increment('stock', $trx->quantity);
                }
            }
        });
    }

   
    // ini teh relasi ke produk sama code promo
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class, 'promo_code_id');
    }
}
