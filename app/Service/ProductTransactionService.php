<?php

// saya bikin sevice buat handle logic transaksi produk, jadi back endnya misah dan biar lebih rapi, biar ngga pusing juga hehe

namespace App\Service;

use App\Models\Produk;
use App\Models\ProdukTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductTransactionService
{
    
    // Buat transaksi produk baru
    public function create(array $data): ProdukTransaction
    {
        return DB::transaction(function () use ($data) {

            // lock produk
            $product = Produk::lockForUpdate()
                ->findOrFail($data['produk_id']);

            // validasi stok (HANYA CEK, TIDAK POTONG) SEBELUM CREATE TRANSAKSI
            if ($data['quantity'] > $product->stock) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok tidak mencukupi.',
                ]);
            }

            // CREATE TRANSAKSI
            // status bayar mengikuti input form
            // default = false (kalau ngga diisi)
            // LOGIC POTONG STOK DIHANDLE OLEH MODEL
            return ProdukTransaction::create([
                ...$data,
                'is_paid' => $data['is_paid'] ?? false,
            ]);
        });
    }

    // UPDATE TRANSAKSI PRODUK
    public function update(ProdukTransaction $transaction, array $data): ProdukTransaction
    {
        return DB::transaction(function () use ($transaction, $data) {

            // JIKA SUDAH DIBAYAR, QTY TIDAK BOLEH DIUBAH
            if (
                $transaction->is_paid === true &&
                isset($data['quantity']) &&
                $data['quantity'] != $transaction->quantity
            ) {
                throw ValidationException::withMessages([
                    'quantity' => 'Quantity tidak bisa diubah setelah dibayar.',
                ]);
            }

            // UPDATE DATA
            // LOGIC STOK DIHANDLE OLEH MODEL 
            $transaction->update($data);

            return $transaction;
        });
    }
}
