<?php

namespace App\Filament\Resources\Areas;

use App\Filament\Resources\Areas\Pages\ManageAreas;
use App\Models\Area;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/** ADM-03: area/kampus populer untuk pencarian (`/area/{slug}`) dan carousel Destinasi Favorit di Beranda. */
class AreaResource extends Resource
{
    protected static ?string $model = Area::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $modelLabel = 'area';

    protected static ?string $pluralModelLabel = 'area & kampus';

    protected static string|\UnitEnum|null $navigationGroup = 'Master data';

    protected static ?int $navigationSort = 21;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama lengkap')->required()->maxLength(120)->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
            TextInput::make('short_name')->label('Nama pendek')->required()->maxLength(40),
            TextInput::make('slug')->label('Slug URL')->required()->maxLength(140)->unique(ignoreRecord: true)->prefix('/area/'),
            Select::make('type')->label('Jenis')->options(['kampus' => 'Kampus', 'perkantoran' => 'Perkantoran', 'area' => 'Area'])->required(),
            TextInput::make('city')->label('Kota')->required()->maxLength(80),
            TextInput::make('province')->label('Provinsi')->required()->maxLength(80),
            TextInput::make('lat')->label('Lintang')->numeric()->required()->rule('between:-11,6'),
            TextInput::make('lng')->label('Bujur')->numeric()->required()->rule('between:95,141'),
            TextInput::make('default_radius_m')->label('Radius pencarian')->numeric()->suffix('meter')->default(3000)->required(),
            TagsInput::make('aliases')->label('Nama lain (untuk pencarian)')->placeholder('cth: UI, Kampus UI'),
            TextInput::make('image_path')->label('Foto (path di public/images)')->placeholder('/images/area/area-ui.jpg')
                ->helperText('Setelah menambah file baru, jalankan php artisan seatap:image-variants.'),
            TextInput::make('sort_order')->label('Urutan')->numeric()->default(0)->required(),
            Toggle::make('is_featured')->label('Tampil di Destinasi Favorit'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->description(fn (Area $record) => "{$record->city}, {$record->province}"),
                TextColumn::make('type')->label('Jenis')->badge()->color('gray'),
                TextColumn::make('slug')->label('URL')->prefix('/area/')->fontFamily('mono'),
                IconColumn::make('is_featured')->label('Favorit')->boolean(),
                TextColumn::make('sort_order')->label('Urutan')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAreas::route('/'),
        ];
    }
}
