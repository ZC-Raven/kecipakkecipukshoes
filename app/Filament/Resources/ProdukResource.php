<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProdukResource\Pages;
use App\Filament\Resources\ProdukResource\RelationManagers;
use App\Models\Produk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;


class ProdukResource extends Resource
{
    protected static ?string $model = Produk::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // === PRODUCT INFORMATION ===
                Forms\Components\Section::make('Informasi Produk')
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Name')
                                    ->unique(ignoreRecord: true)
                                    ->rules([
                                        'required',
                                        'string',
                                        'min:5',
                                        'max:255',
                                    ])
                                    ->validationMessages([
                                        'required' => 'Nama produk wajib diisi.',
                                        'unique' => 'Nama produk sudah digunakan.',
                                        'min' => 'Nama produk minimal :min karakter.',
                                        'max' => 'Nama produk maksimal :max karakter.',
                                    ]),

                                Forms\Components\TextInput::make('price')
                                    ->label('Price')
                                    ->prefix('Rp')
                                    ->rules([
                                        'required',
                                        'numeric',
                                        'min:100000',
                                    ])
                                    ->validationMessages([
                                        'numeric' => 'Harga produk harus berupa angka.',
                                        'min' => 'Harga produk minimal Rp100.000.',
                                    ]),
                            ]),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\FileUpload::make('thumbnail')
                                    ->label('Thumbnail')
                                    ->image()
                                    ->directory('produk')
                                    ->maxSize(1024)
                                    ->imagePreviewHeight(100)
                                    ->required()
                                    ->nullable(),

                                Forms\Components\Repeater::make('photos')
                                    ->label('Photos')
                                    ->relationship('photos')
                                    ->schema([
                                        Forms\Components\FileUpload::make('photo')
                                            ->image()
                                            ->directory('produk/photos')
                                            ->required()
                                            ->imagePreviewHeight(100),
                                    ]),
                            ]),

                        Forms\Components\Repeater::make('sizes')
                            ->label('Product Size')
                            ->relationship('sizes')
                            ->schema([
                                Forms\Components\Select::make('size')
                                    ->label('Size')
                                    ->distinct()
                                    ->required()
                                    ->options(
                                        collect(range(32, 44))
                                            ->mapWithKeys(fn($size) => [$size => (string) $size,])
                                            ->toArray()
                                    )
                                    ->validationMessages([
                                        'distinct' => 'Ukuran yang dipilih tidak boleh ada yang sama.',
                                    ])
                                    ->required(),
                            ]),
                    ]),

                // === INFORMASI TAMBAHAN ===
                Forms\Components\Section::make('Additional Information')
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Textarea::make('about')
                                    ->label('About')
                                    ->required()
                                    ->maxLength(1000),

                                Forms\Components\Select::make('is_popular')
                                    ->label('Is_popular')
                                    ->options([
                                        1 => 'Yes',
                                        0 => 'No',
                                    ])
                                    ->required()
                                    ->placeholder('Select an option'),
                            ]),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('category_id')
                                    ->label('Category')
                                    ->relationship('category', 'name')
                                    ->searchable()
                                    ->required()
                                    ->placeholder('Select an option'),

                                Forms\Components\Select::make('brand_id')
                                    ->label('Brand')
                                    ->relationship('brand', 'name')
                                    ->searchable()
                                    ->required()
                                    ->placeholder('Select an option'),
                            ]),

                        Forms\Components\TextInput::make('stock')
                            ->label('Stock')
                            ->numeric()
                            ->required()
                            ->suffix('pcs'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
        // buat nampilin kolom yang ada di tabel produk
            ->columns([
                Tables\Columns\ImageColumn::make('thumbnail')
                    ->label('Thumbnail')
                    ->size(50),

                Tables\Columns\TextColumn::make('name')
                    ->label('Product Name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('brand.name')
                    ->label('Brand')
                    ->sortable(),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable(),

                Tables\Columns\TextColumn::make('price')
                    ->label('Price')
                    ->money('idr', true)
                    ->sortable(),

                Tables\Columns\TextColumn::make('stock')
                    ->label('Stock')
                    ->suffix(' pcs')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_popular')
                    ->label('Popular')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make()->label('Sampah'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make()->label('Lihat'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProduks::route('/'),
            'create' => Pages\CreateProduk::route('/create'),
            'edit' => Pages\EditProduk::route('/{record}/edit'),
        ];
    }

    // Soft Deletes
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}