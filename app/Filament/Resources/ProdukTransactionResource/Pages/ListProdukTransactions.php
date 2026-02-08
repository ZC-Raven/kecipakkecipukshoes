<?php

namespace App\Filament\Resources\ProdukTransactionResource\Pages;

use App\Filament\Resources\ProdukTransactionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProdukTransactions extends ListRecords
{
    protected static string $resource = ProdukTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
