<?php

namespace App\Filament\Resources\Properties;

use App\Actions\Property\PropertyVerification;
use App\Enums\PropertyStatus;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Filament\Resources\Properties\Pages\ViewProperty;
use App\Filament\Support\StatusBadge;
use App\Models\Property;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;

/** ADM-01: meninjau properti sebelum tampil di pencarian, menyetujui atau menolak dengan alasan. */
class PropertyResource extends Resource
{
    protected static ?string $model = Property::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $modelLabel = 'properti';

    protected static ?string $pluralModelLabel = 'properti';

    protected static ?string $navigationLabel = 'Verifikasi properti';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationBadge(): ?string
    {
        $count = Property::where('status', PropertyStatus::MenungguVerifikasi)->count();

        return $count ? (string) $count : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Foto')
                ->description('Minimal 3 foto. Periksa apakah foto sesuai nama dan alamat, bukan foto stok atau milik kos lain.')
                ->schema([
                    ImageEntry::make('photo_urls')
                        ->hiddenLabel()
                        ->state(fn (Property $record) => $record->photos->map(fn ($p) => url($p->url()))->all())
                        ->imageHeight(160)
                        ->extraImgAttributes(['class' => 'rounded-lg object-cover']),
                ])
                ->columnSpanFull(),
            Section::make('Data properti')->schema([
                Grid::make(2)->schema([
                    TextEntry::make('name')->label('Nama kos'),
                    TextEntry::make('status')->label('Status')->badge()
                        ->formatStateUsing(fn ($state) => StatusBadge::label($state))
                        ->color(fn ($state) => StatusBadge::color($state)),
                    TextEntry::make('gender_type')->label('Tipe')->formatStateUsing(fn ($state) => StatusBadge::label($state)),
                    TextEntry::make('submitted_at')->label('Diajukan')->dateTime('j M Y, H.i')->placeholder('–'),
                    TextEntry::make('address_line')->label('Alamat lengkap')->columnSpanFull(),
                    TextEntry::make('district')->label('Kecamatan'),
                    TextEntry::make('city')->label('Kota')->formatStateUsing(fn ($state, Property $record) => "{$state}, {$record->province}"),
                    TextEntry::make('map')->label('Titik peta')
                        ->state(fn (Property $record) => "{$record->lat}, {$record->lng}")
                        ->url(fn (Property $record) => "https://www.openstreetmap.org/?mlat={$record->lat}&mlon={$record->lng}#map=17/{$record->lat}/{$record->lng}", true)
                        ->color('primary'),
                    TextEntry::make('google_place_id')->label('Alamat dari Google Maps')->placeholder('Diisi manual (tidak dipilih dari Google)')
                        ->formatStateUsing(fn (?string $state) => $state ? 'Place ID: '.$state : null)
                        ->url(fn (Property $record) => $record->google_place_id ? 'https://www.google.com/maps/place/?q=place_id:'.$record->google_place_id : ($record->google_maps_url ?: null), true)
                        ->color('primary')
                        ->state(fn (Property $record) => $record->google_place_id ?: $record->google_maps_url),
                    TextEntry::make('address_confirmed_at')->label('Pin dikonfirmasi pemilik')->dateTime('j M Y, H.i')->placeholder('–'),
                    TextEntry::make('deposit_amount')->label('Deposit')->formatStateUsing(fn ($state) => 'Rp'.Number::format((int) $state, locale: 'id')),
                    TextEntry::make('description')->label('Deskripsi')->columnSpanFull()->placeholder('–'),
                    TextEntry::make('rules')->label('Peraturan')->columnSpanFull()->placeholder('–'),
                    TextEntry::make('rejection_reason')->label('Alasan ditolak / ditangguhkan')->columnSpanFull()
                        ->visible(fn (Property $record) => filled($record->rejection_reason))->color('danger'),
                ]),
            ])->columnSpan(2),
            Section::make('Pemilik')->schema([
                TextEntry::make('owner.name')->label('Nama'),
                TextEntry::make('owner.phone')->label('WhatsApp')
                    ->url(fn (Property $record) => $record->owner->phone ? 'https://wa.me/'.ltrim($record->owner->phone, '+') : null, true),
                TextEntry::make('owner.email')->label('Email')->placeholder('–'),
                TextEntry::make('owner.ownerProfile.kyc_status')->label('Akun pembayaran (KYC)')->badge()->placeholder('belum_dibuat'),
                TextEntry::make('owner_properties')->label('Properti lain milik pemilik')
                    ->state(fn (Property $record) => Property::where('owner_id', $record->owner_id)->whereKeyNot($record->id)->count()),
            ])->columnSpan(1),
            Section::make('Tipe kamar')->schema([
                RepeatableEntry::make('roomTypes')->hiddenLabel()->schema([
                    TextEntry::make('name')->label('Nama'),
                    TextEntry::make('monthly_price')->label('Harga/bulan')->formatStateUsing(fn ($state) => 'Rp'.Number::format((int) $state, locale: 'id')),
                    TextEntry::make('size_m2')->label('Luas')->suffix(' m²')->placeholder('–'),
                    TextEntry::make('total_count')->label('Jumlah kamar'),
                ])->columns(4),
            ])->columnSpanFull(),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama kos')->searchable()->description(fn (Property $record) => "{$record->district}, {$record->city}"),
                TextColumn::make('owner.name')->label('Pemilik')->searchable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => StatusBadge::label($state))
                    ->color(fn ($state) => StatusBadge::color($state)),
                TextColumn::make('photos_count')->counts('photos')->label('Foto'),
                TextColumn::make('submitted_at')->label('Diajukan')->since()->sortable()->placeholder('–'),
            ])
            ->defaultSort('submitted_at')
            ->recordActions([ViewAction::make()->label('Tinjau')]);
    }

    /** @return list<Action> */
    public static function reviewActions(): array
    {
        $reason = Textarea::make('reason')->label('Alasan (dikirim ke pemilik)')->required()->maxLength(500)->rows(3);

        return [
            Action::make('approve')->label('Setujui & tayangkan')->color('success')->icon(Heroicon::OutlinedCheckCircle)
                ->visible(fn (Property $record) => $record->status === PropertyStatus::MenungguVerifikasi)
                ->requiresConfirmation()
                ->modalDescription('Properti langsung tampil di pencarian publik.')
                ->action(function (Property $record) {
                    app(PropertyVerification::class)->approve($record, auth()->user());
                    Notification::make()->success()->title("{$record->name} disetujui dan tayang.")->send();
                }),
            Action::make('reject')->label('Tolak')->color('danger')->icon(Heroicon::OutlinedXCircle)
                ->visible(fn (Property $record) => $record->status === PropertyStatus::MenungguVerifikasi)
                ->schema([$reason])
                ->action(function (Property $record, array $data) {
                    app(PropertyVerification::class)->reject($record, auth()->user(), $data['reason']);
                    Notification::make()->success()->title("{$record->name} ditolak.")->send();
                }),
            Action::make('suspend')->label('Tangguhkan')->color('danger')->icon(Heroicon::OutlinedPauseCircle)
                ->visible(fn (Property $record) => $record->status === PropertyStatus::Aktif)
                ->schema([$reason])
                ->modalDescription('Properti disembunyikan dari pencarian; penghuni dan tagihan yang berjalan tidak terpengaruh.')
                ->action(function (Property $record, array $data) {
                    app(PropertyVerification::class)->suspend($record, auth()->user(), $data['reason']);
                    Notification::make()->success()->title("{$record->name} ditangguhkan.")->send();
                }),
            Action::make('reactivate')->label('Aktifkan kembali')->icon(Heroicon::OutlinedPlayCircle)
                ->visible(fn (Property $record) => $record->status === PropertyStatus::Nonaktif)
                ->requiresConfirmation()
                ->action(function (Property $record) {
                    app(PropertyVerification::class)->reactivate($record, auth()->user());
                    Notification::make()->success()->title("{$record->name} tayang kembali.")->send();
                }),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProperties::route('/'),
            'view' => ViewProperty::route('/{record}'),
        ];
    }
}
