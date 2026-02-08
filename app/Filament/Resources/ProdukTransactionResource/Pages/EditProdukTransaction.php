<?php

namespace App\Filament\Resources\ProdukTransactionResource\Pages;

use App\Filament\Resources\ProdukTransactionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Service\ProductTransactionService;
use Illuminate\Database\Eloquent\Model; 
class EditProdukTransaction extends EditRecord
{
    protected static string $resource = ProdukTransactionResource::class;

     protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(ProductTransactionService::class)
            ->update($record, $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }
}
