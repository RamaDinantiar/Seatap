<?php

namespace App\Filament\Resources\Payments;

use App\Actions\Billing\MarkInvoicePaid;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Payments\Pages\ManagePayments;
use App\Filament\Support\StatusBadge;
use App\Models\Payment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

/**
 * Pembayaran online. Fokus utama: status *Perlu ditinjau* (nominal dari penyedia tidak cocok, TRD 7.5),
 * yang diputuskan admin setelah mengecek dashboard penyedia dan menghubungi pemilik (App Flow 6.4).
 */
class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $modelLabel = 'pembayaran';

    protected static ?string $pluralModelLabel = 'pembayaran';

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?int $navigationSort = 10;

    public static function getNavigationBadge(): ?string
    {
        $count = Payment::where('status', PaymentStatus::PerluDitinjau)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['invoice.tenant', 'owner']))
            ->columns([
                TextColumn::make('invoice.number')->label('Tagihan')->searchable()->description(fn (Payment $record) => $record->invoice?->tenant?->name),
                TextColumn::make('owner.name')->label('Pemilik'),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn ($state) => 'Rp'.Number::format((int) $state, locale: 'id'))->alignEnd(),
                TextColumn::make('channel')->label('Kanal')->badge()->color('gray'),
                TextColumn::make('method')->label('Metode')->placeholder('–'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => StatusBadge::label($state))
                    ->color(fn ($state) => StatusBadge::color($state)),
                TextColumn::make('failure_reason')->label('Catatan')->wrap()->placeholder('–'),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('j M Y, H.i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                    ->default(PaymentStatus::PerluDitinjau->value),
            ])
            ->recordActions([
                Action::make('accept')->label('Terima pembayaran')->color('success')->icon(Heroicon::OutlinedCheckCircle)
                    ->visible(fn (Payment $record) => $record->status === PaymentStatus::PerluDitinjau)
                    ->requiresConfirmation()
                    ->modalDescription('Pastikan dana benar-benar masuk di dashboard penyedia pembayaran. Tagihan akan ditandai Lunas.')
                    ->action(function (Payment $record) {
                        app(MarkInvoicePaid::class)->fromPayment($record, $record->method ?? 'ONLINE');
                        Notification::make()->success()->title('Pembayaran diterima; tagihan lunas.')->send();
                    }),
                Action::make('decline')->label('Tolak')->color('danger')->icon(Heroicon::OutlinedXCircle)
                    ->visible(fn (Payment $record) => $record->status === PaymentStatus::PerluDitinjau)
                    ->schema([Textarea::make('reason')->label('Alasan')->required()->maxLength(120)])
                    ->action(function (Payment $record, array $data) {
                        DB::transaction(function () use ($record, $data) {
                            $record->update(['status' => PaymentStatus::Gagal, 'failure_reason' => $data['reason']]);
                            $invoice = $record->invoice;

                            if ($invoice->status === InvoiceStatus::Pending && ! $invoice->payments()->where('status', PaymentStatus::Pending)->exists()) {
                                $invoice->update(['status' => InvoiceStatus::BelumDibayar]);
                            }
                        });
                        Notification::make()->success()->title('Pembayaran ditolak; tagihan bisa dibayar ulang.')->send();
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
            'index' => ManagePayments::route('/'),
        ];
    }
}
