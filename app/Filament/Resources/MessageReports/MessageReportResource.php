<?php

namespace App\Filament\Resources\MessageReports;

use App\Filament\Resources\MessageReports\Pages\ManageMessageReports;
use App\Models\MessageReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Laporan pesan chat dari pemilik kos: tinjau cuplikan percakapan, lalu blokir pengguna bila terbukti melanggar. */
class MessageReportResource extends Resource
{
    protected static ?string $model = MessageReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static ?string $modelLabel = 'laporan pesan';

    protected static ?string $pluralModelLabel = 'laporan pesan';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $count = MessageReport::where('status', 'baru')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('reporter.name')->label('Pelapor (pemilik kos)'),
            TextEntry::make('reportedUser.name')->label('Dilaporkan'),
            TextEntry::make('reason')->label('Alasan')->formatStateUsing(fn (string $state) => MessageReport::REASONS[$state] ?? $state),
            TextEntry::make('status')->label('Status')->formatStateUsing(fn (string $state) => MessageReport::STATUSES[$state] ?? $state)->badge(),
            TextEntry::make('note')->label('Catatan pelapor')->placeholder('–')->columnSpanFull(),
            TextEntry::make('context')->label('Cuplikan percakapan')->columnSpanFull()->placeholder('Isi pesan sudah dihapus atas permintaan pengguna.')
                ->state(fn (MessageReport $record) => collect($record->context ?? [])
                    ->map(fn (array $m) => '['.Carbon::parse($m['at'])->format('j M, H.i').'] '.ucfirst($m['from']).': '.$m['body'])->implode("\n"))
                ->extraAttributes(['style' => 'white-space: pre-line']),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Dilaporkan')->dateTime('j M Y, H.i')->sortable(),
                TextColumn::make('reportedUser.name')->label('Dilaporkan')->searchable(),
                TextColumn::make('reporter.name')->label('Pelapor')->searchable(),
                TextColumn::make('reason')->label('Alasan')->badge()->color('gray')->formatStateUsing(fn (string $state) => MessageReport::REASONS[$state] ?? $state),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => MessageReport::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'baru' => 'danger',
                        'ditinjau' => 'warning',
                        default => 'success',
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(MessageReport::STATUSES)->default('baru'),
                SelectFilter::make('reason')->label('Alasan')->options(MessageReport::REASONS),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('review')->label('Tandai ditinjau')->icon(Heroicon::OutlinedEye)
                    ->visible(fn (MessageReport $record) => $record->status === 'baru')
                    ->action(fn (MessageReport $record) => $record->update(['status' => 'ditinjau'])),
                Action::make('block')->label('Blokir pengguna')->color('danger')->icon(Heroicon::OutlinedNoSymbol)
                    ->visible(fn (MessageReport $record) => $record->status !== 'selesai' && ! $record->reportedUser->isBlocked())
                    ->schema([Textarea::make('reason')->label('Alasan blokir')->required()->maxLength(255)])
                    ->modalDescription('Pengguna keluar dari semua perangkat dan tidak bisa masuk lagi. Laporan ditandai selesai.')
                    ->action(function (MessageReport $record, array $data) {
                        $user = $record->reportedUser;
                        $user->forceFill(['status' => 'diblokir', 'blocked_reason' => $data['reason'], 'remember_token' => null])->save();
                        DB::table('sessions')->where('user_id', $user->id)->delete();
                        $record->update(['status' => 'selesai', 'handled_at' => now()]);
                        Notification::make()->success()->title("{$user->name} diblokir.")->send();
                    }),
                Action::make('resolve')->label('Selesai')->icon(Heroicon::OutlinedCheckCircle)
                    ->visible(fn (MessageReport $record) => $record->status !== 'selesai')
                    ->requiresConfirmation()->modalDescription('Tandai laporan ini selesai tanpa memblokir pengguna.')
                    ->action(fn (MessageReport $record) => $record->update(['status' => 'selesai', 'handled_at' => now()])),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMessageReports::route('/'),
        ];
    }
}
