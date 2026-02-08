<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProdukTransactionResource\Pages;
use App\Filament\Resources\ProdukTransactionResource\RelationManagers;
use App\Models\ProdukTransaction;
use Doctrine\DBAL\Schema\Column;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Notifications\Notification;
use App\Models\Produk;
use Barryvdh\DomPDF\Facade\Pdf;

class ProdukTransactionResource extends Resource
{

    protected static ?string $model = ProdukTransaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    // fungsi buat nampilin stok produk pas produk dipilih
    protected static function getQty($state, callable $set)
    {
        $product = Produk::find($state);
        $set('stock', $product ? (int) $product->stock : null);
    }

    protected static function validateQtyAgainstStock(?int $qty, callable $get): void
    {
        if ($qty === null || $qty <= 0) {
            return;
        }

        $produkId = $get('produk_id');

        if (!$produkId) {
            return;
        }

        $produk = Produk::find($produkId);

        if (!$produk) {
            return;
        }

        // notifikasi kalo stok gak cukup
        if ($qty > $produk->stock) {
            Notification::make()
                ->title('Stok tidak mencukupi')
                ->body("Stok tersedia: {$produk->stock}")
                ->danger()
                ->send();
        }
    }


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // === INFORMASI PELANGGAN ===
                Forms\Components\Section::make('Informasi Pelanggan')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Pelanggan')
                            ->required(),

                        Forms\Components\TextInput::make('phone')
                            ->label('Nomor Telepon')
                            ->required()
                            ->tel()
                            // kalo ini buat validasi nomor telepon sesuai format, jadi dia harus diawali dengan angka + atau angka biasa, soalnya buat nomor telepon  pelanggan internasional kan ada yang pake kode negara juga
                            ->telRegex('/^[+]*[(]{0,1}[0-9]{1,4}[)]{0,1}[-\s\.\/0-9]*$/')
                            // custom validation messages, biar gak pake yang default filametn hehe :)
                            ->validationMessages([
                                'required' => 'Nomor telepon wajib diisi!',
                                'regex' => 'Nomor hanya bisa diisi oleh angka!'
                            ]),

                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required(),
                    ])
                    ->columns(3),
                // === INFORMASI PENGIRIMAN ===
                Forms\Components\Section::make('Informasi Pengiriman')
                    ->schema([
                        Forms\Components\TextInput::make('city')
                            ->label('Kota/Kabupaten')
                            ->required(),

                        Forms\Components\TextInput::make('post_code')
                            ->label('Kode Pos')
                            ->numeric()
                            ->required(),

                        Forms\Components\Textarea::make('address')
                            ->label('Alamat')
                            ->required(),
                    ])
                    ->columns(3),

                // === DETAIL PRODUK ===
                Forms\Components\Section::make('Detail Produk')
                    ->schema([
                        Forms\Components\Select::make('produk_id')
                            ->label('Sepatu')
                            // buat nampilin data dari tabel produk
                            ->relationship('produk', 'name')
                            // biar bisa dicari
                            ->searchable()
                            ->required()
                            ->reactive()
                            // fungsi buat nampilin stok produk pas produk dipilih, jadi tau kalo stoknya ada atau enggak
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                $produk = \App\Models\Produk::find($state);

                                if ($produk && $get('quantity')) {
                                    $set('sub_total_amount', $produk->price * $get('quantity'));
                                    $set('grand_total_amount', $produk->price * $get('quantity'));
                                }

                                static::getQty($state, $set);
                            }),

                        Forms\Components\Select::make('shoe_size')
                            ->label('Ukuran')
                            ->options(function (callable $get) {
                                $productId = $get('produk_id');

                                if (!$productId) {
                                    return [];
                                }

                                return \App\Models\ProdukSize::where('produk_id', $productId)
                                    ->pluck('size', 'id');
                            })
                            ->required()
                            ->disabled(fn(callable $get) => !$get('produk_id')),

                        Forms\Components\TextInput::make('quantity')
                            ->label('Jumlah')
                            ->numeric()
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(
                                function ($state, callable $set, callable $get) {
                                    $produk = \App\Models\Produk::find($get('produk_id'));
                                    static::validateQtyAgainstStock($state, $get);


                                    if ($produk) {
                                        $subTotal = $produk->price * $state;
                                        $set('sub_total_amount', $subTotal);
                                        $set('grand_total_amount', $subTotal);
                                    }
                                }
                            )
                            ->rule(function (callable $get) { // rule buat check data
                                return function ($attribute, $value, $fail) use ($get) {
                                    $stock = $get('stock');

                                    if (!is_numeric($stock)) {
                                        return;
                                    }

                                    if ($value > (int) $get('stock')) {
                                        $fail('Jumlah melebihi stok yang tersedia.');
                                    }
                                };
                            }),

                    ])
                    ->columns(3),

                // === INFORMASI TRANSAKSI ===
                Forms\Components\Section::make('Transaksi')
                    ->schema([
                        Forms\Components\TextInput::make('booking_trx_id')
                            ->label('ID Transaksi')
                            ->disabled()
                            // biar gak ke save ke database
                            ->dehydrated(false)
                            ->hiddenOn('create'),

                        Forms\Components\TextInput::make('sub_total_amount')
                            ->label('Sub Total')
                            ->prefix('Rp')
                            // ini biar gak bisa diubah nilainya
                            ->disabled()
                            ->dehydrated(),

                        Forms\Components\TextInput::make('grand_total_amount')
                            ->label('Grand Total')
                            // ini mah buat nampilin Rp di depan angka
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated(),

                        Forms\Components\Toggle::make('is_paid')
                            ->label('Sudah Dibayar?'),
                    ])
                    ->columns(2),

                // === PROMO & BUKTI PEMBAYARAN ===
                Forms\Components\Section::make('Tambahan')
                    ->schema([
                        Forms\Components\Select::make('promo_code_id')
                            ->label('Kode Promo')
                            ->relationship('promoCode', 'code')
                            ->searchable()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                $promo = \App\Models\PromoCode::find($state);
                                $subTotal = $get('sub_total_amount') ?? 0;

                                if ($promo) {
                                    $set('grand_total_amount', max(0, $subTotal - $promo->discount_amount));
                                } else {
                                    $set('grand_total_amount', $subTotal);
                                }
                            }),

                        Forms\Components\FileUpload::make('proof')
                            ->label('Bukti Pembayaran')
                            ->disk('public')
                            ->directory('transactions')
                            ->image()
                            ->imagePreviewHeight(150)
                            ->nullable(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            // buat nampilin kolom yang ada di tabel produk transaksi
            ->columns([
                Tables\Columns\TextColumn::make('booking_trx_id')
                    ->label('ID Transaksi')
                    ->searchable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Pelanggan'),

                Tables\Columns\TextColumn::make('produk.name')
                    ->label('Sepatu'),

                Tables\Columns\TextColumn::make('quantity')
                    ->label('Jumlah'),

                Tables\Columns\TextColumn::make('sub_total_amount')
                    ->label('Sub Total')
                    ->money('idr', true),

                Tables\Columns\TextColumn::make('grand_total_amount')
                    ->label('Grand Total')
                    ->money('idr', true),

                Tables\Columns\IconColumn::make('is_paid')
                    ->label('Status')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make()->label('Sampah'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Lihat'),
                Tables\Actions\EditAction::make()->label('Ubah'),
                Tables\Actions\DeleteAction::make()->label('Hapus'),
                Tables\Actions\Action::make('download_Invoice')
                    ->label('Cetak Invoice')
                    ->icon('heroicon-o-printer')
                    ->color('#252525')
                    ->action(function ($record) {
                        $record = $record->load('produk');
                        $pdf = Pdf::loadView('pdf.invoice', [
                            'order' => $record
                        ])
                            ->setPaper('a4', 'landscape')
                            ->setOption('margin-top', 10)
                            ->setOption('margin-right', 10)
                            ->setOption('margin-bottom', 10)
                            ->setOption('margin-left', 10);

                        return response()->streamDownload(function () use ($pdf) {
                            echo $pdf->output();
                        }, 'INVOICE-' . $record->invoice_number . '.pdf');
                    })
                    ->visible(fn(ProdukTransaction $record) => $record->is_paid),
            ]) 
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('Hapus'),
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
            'index' => Pages\ListProdukTransactions::route('/'),
            'create' => Pages\CreateProdukTransaction::route('/create'),
            'edit' => Pages\EditProdukTransaction::route('/{record}/edit'),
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
