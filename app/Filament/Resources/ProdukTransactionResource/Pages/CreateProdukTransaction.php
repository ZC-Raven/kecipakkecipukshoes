<?php

namespace App\Filament\Resources\ProdukTransactionResource\Pages;

use App\Filament\Resources\ProdukTransactionResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use App\Service\ProductTransactionService;
use Illuminate\Database\Eloquent\Model;

class CreateProdukTransaction extends CreateRecord
{
    protected static string $resource = ProdukTransactionResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(ProductTransactionService::class)
            ->create($data);
    }
}

