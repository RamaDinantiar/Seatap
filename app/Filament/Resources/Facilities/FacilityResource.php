<?php

namespace App\Filament\Resources\Facilities;

use App\Filament\Resources\Facilities\Pages\ManageFacilities;
use App\Models\Facility;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** ADM-03: master data fasilitas yang dipilih pemilik dan dipakai sebagai filter pencarian. */
class FacilityResource extends Resource
{
    protected static ?string $model = Facility::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $modelLabel = 'fasilitas';

    protected static ?string $pluralModelLabel = 'fasilitas';

    protected static string|\UnitEnum|null $navigationGroup = 'Master data';

    protected static ?int $navigationSort = 20;

    /** Ikon yang tersedia di frontend (resources/js/components/shared/facility-icon.tsx); ikon lain tampil sebagai tanda centang. */
    public const ICONS = ['air-vent', 'fan', 'shower-head', 'heater', 'bed-double', 'archive', 'armchair', 'app-window', 'tv', 'wifi', 'bike', 'car', 'cooking-pot', 'washing-machine', 'sofa', 'cctv', 'shield-check', 'clock', 'shirt'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(60),
            Select::make('scope')->label('Berlaku untuk')->options(['kamar' => 'Kamar', 'umum' => 'Area umum kos'])->required(),
            Select::make('icon')->label('Ikon')->options(array_combine(self::ICONS, self::ICONS))->searchable()->required(),
            TextInput::make('sort_order')->label('Urutan')->numeric()->default(0)->required(),
            Toggle::make('is_filterable')->label('Bisa dipakai sebagai filter pencarian')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('scope')->label('Berlaku untuk')->badge()->color('gray')
                    ->formatStateUsing(fn (string $state) => $state === 'kamar' ? 'Kamar' : 'Area umum'),
                TextColumn::make('icon')->label('Ikon')->fontFamily('mono'),
                IconColumn::make('is_filterable')->label('Filter')->boolean(),
                TextColumn::make('sort_order')->label('Urutan')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->filters([SelectFilter::make('scope')->label('Berlaku untuk')->options(['kamar' => 'Kamar', 'umum' => 'Area umum'])])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Fasilitas ini juga hilang dari semua properti dan tipe kamar yang memakainya.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFacilities::route('/'),
        ];
    }
}
