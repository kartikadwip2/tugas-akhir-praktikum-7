<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PembeliResource\Pages;
use App\Filament\Resources\PembeliResource\RelationManagers;
use App\Models\Pembeli;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

// untuk form dan table
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\Select;

// untuk model ke user
use App\Models\User;

// IMPORT SERVICE & NOTIFIKASI
use App\Services\FonnteService;
use Filament\Notifications\Notification;

class PembeliResource extends Resource
{
    protected static ?string $model = Pembeli::class;

    protected static ?string $navigationIcon = 'heroicon-o-face-smile';

    protected static ?string $navigationLabel = 'Pembeli';

    protected static ?string $navigationGroup = 'Masterdata';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //direlasikan ke tabel user
                Select::make('user_id')
                    ->label('User Id')
                    ->relationship('user', 'email')
                    ->searchable() 
                    ->preload() 
                    ->required()
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set) {
                        if ($state) {
                            $user = User::find($state);
                            $set('nama_pembeli', $user->name);
                        }
                    })
                , 

                TextInput::make('kode_pembeli')
                    ->default(fn () => Pembeli::getKodePembeli()) 
                    ->label('Kode Pembeli')
                    ->required()
                    ->readonly() 
                ,
                TextInput::make('nama_pembeli')
                    ->required()
                    ->placeholder('Masukkan nama pembeli') 
                    ->readonly() 
                ,
                TextInput::make('alamat')
                    ->required()
                    ->placeholder('Masukkan alamat pembeli') 
                ,
                TextInput::make('telepon')
                    ->required()
                    ->placeholder('Masukkan nomor telepon') 
                    ->numeric() 
                    ->prefix('+62') 
                    ->extraAttributes(['pattern' => '^[0-9]+$', 'title' => 'Masukkan angka yang diawali dengan 0']) 
                ,
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_pembeli'),
                TextColumn::make('nama_pembeli'),
                TextColumn::make('alamat'),
                TextColumn::make('telepon'),
            ])
            ->filters([
                //
            ])
            ->actions([
                // INI TAMBAHANNYA: Tombol kirim WA
                Tables\Actions\Action::make('kirimWhatsApp')
                    ->label('Kirim WA')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->action(function (Pembeli $record, FonnteService $fonnte) {
                        $pesan = "Halo *{$record->nama_pembeli}*, ini adalah pesan dari Toko Mukena 2026.";
                        
                        $response = $fonnte->sendMessage($record->telepon, $pesan);

                        if (isset($response['status']) && $response['status']) {
                            Notification::make()->title('WA Terkirim!')->success()->send();
                        } else {
                            Notification::make()->title('Gagal Kirim WA')->danger()->send();
                        }
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListPembelis::route('/'),
            'create' => Pages\CreatePembeli::route('/create'),
            'edit' => Pages\EditPembeli::route('/{record}/edit'),
        ];
    }
}