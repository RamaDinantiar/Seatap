<?php

namespace App\Filament\Resources\PaymentWebhookEvents;

use App\Filament\Resources\PaymentWebhookEvents\Pages\ManagePaymentWebhookEvents;
use App\Jobs\ProcessXenditInvoiceEvent;
use App\Models\PaymentWebhookEvent;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** ADM-05: log webhook pembayaran dan kirim ulang pemrosesan event yang gagal. */
class PaymentWebhookEventResource extends Resource
{
    protected static ?string $model = PaymentWebhookEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static ?string $modelLabel = 'event webhook';

    protected static ?string $pluralModelLabel = 'log webhook';

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?int $navigationSort = 11;

    /**
     * Event yang belum selesai diproses lebih dari 10 menit dianggap gagal (antrean mencoba ulang 5 kali).
     *
     * @return Builder<PaymentWebhookEvent>
     */
    public static function stuckEvents(): Builder
    {
        return PaymentWebhookEvent::query()->whereNull('processed_at')->where('created_at', '<', now()->subMinutes(10));
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('event_key')->label('Kunci event'),
            TextEntry::make('processed_at')->label('Diproses')->dateTime('j M Y, H.i.s')->placeholder('Belum'),
            TextEntry::make('payload')->label('Isi')->columnSpanFull()
                ->state(fn (PaymentWebhookEvent $record) => json_encode($record->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                ->fontFamily('mono')->copyable(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('provider')->label('Penyedia')->badge()->color('gray'),
                TextColumn::make('event_key')->label('Kunci event')->searchable()->fontFamily('mono'),
                TextColumn::make('processed_at')->label('Diproses')->dateTime('j M Y, H.i')
                    ->placeholder('Belum')->color(fn ($state) => $state ? null : 'danger'),
                TextColumn::make('created_at')->label('Diterima')->dateTime('j M Y, H.i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('processed_at')->label('Sudah diproses')->nullable(),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('reprocess')->label('Proses ulang')->icon(Heroicon::OutlinedArrowPath)
                    ->requiresConfirmation()
                    ->modalDescription('Status selalu dicek ulang ke penyedia dan hanya bisa maju, jadi aman diproses lagi.')
                    ->action(function (PaymentWebhookEvent $record) {
                        $record->update(['processed_at' => null]);
                        ProcessXenditInvoiceEvent::dispatch($record->id);
                        Notification::make()->success()->title('Event dikirim ulang ke antrean.')->send();
                    }),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePaymentWebhookEvents::route('/'),
        ];
    }
}
