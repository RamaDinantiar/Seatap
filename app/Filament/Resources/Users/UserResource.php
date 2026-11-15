<?php

namespace App\Filament\Resources\Users;

use App\Enums\AccountType;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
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

/** ADM-04: memblokir akun yang melanggar ketentuan. Akun yang diblokir tidak bisa masuk dan sesinya diakhiri. */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'pengguna';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->description(fn (User $record) => $record->email),
                TextColumn::make('phone')->label('WhatsApp')->searchable()->placeholder('–'),
                TextColumn::make('account_type')->label('Jenis')->badge()->formatStateUsing(fn (AccountType $state) => $state->label())->color('gray'),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (string $state) => match ($state) {
                        'aktif' => 'success',
                        'diundang' => 'info',
                        'menunggu_verifikasi' => 'warning',
                        'diblokir' => 'danger',
                        default => 'gray', // dianonimkan
                    }),
                // ADM-02: status verifikasi sub-akun pembayaran pemilik.
                TextColumn::make('ownerProfile.kyc_status')->label('Sub-akun bayar')->badge()->placeholder('–')
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'aktif' => 'Aktif',
                        'menunggu_verifikasi' => 'Menunggu verifikasi',
                        'ditolak', 'ditangguhkan' => 'Bermasalah',
                        default => 'Belum dibuat',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'aktif' => 'success',
                        'menunggu_verifikasi' => 'warning',
                        'ditolak', 'ditangguhkan' => 'danger',
                        default => 'gray',
                    })
                    ->description(fn (User $record) => $record->ownerProfile?->xendit_sub_account_id),
                TextColumn::make('blocked_reason')->label('Alasan blokir')->wrap()->placeholder('–')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Bergabung')->date('j M Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('account_type')->label('Jenis akun')->options(collect(AccountType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])),
                SelectFilter::make('status')->options(['aktif' => 'Aktif', 'diundang' => 'Diundang', 'menunggu_verifikasi' => 'Menunggu verifikasi', 'diblokir' => 'Diblokir', 'dianonimkan' => 'Dianonimkan', 'dihapus' => 'Dihapus pengguna']),
            ])
            ->recordActions([
                Action::make('block')->label('Blokir')->color('danger')->icon(Heroicon::OutlinedNoSymbol)
                    ->visible(fn (User $record) => ! $record->isBlocked() && $record->account_type !== AccountType::Admin)
                    ->schema([Textarea::make('reason')->label('Alasan')->required()->maxLength(255)])
                    ->modalDescription('Pengguna langsung keluar dari semua perangkat dan tidak bisa masuk lagi. Data, tagihan, dan penghuniannya tetap tersimpan.')
                    ->action(function (User $record, array $data) {
                        $record->forceFill(['status' => 'diblokir', 'blocked_reason' => $data['reason'], 'remember_token' => null])->save();
                        DB::table('sessions')->where('user_id', $record->id)->delete();
                        Notification::make()->success()->title("{$record->name} diblokir.")->send();
                    }),
                Action::make('unblock')->label('Buka blokir')->icon(Heroicon::OutlinedLockOpen)
                    ->visible(fn (User $record) => $record->isBlocked())
                    ->requiresConfirmation()
                    ->action(function (User $record) {
                        // Akun undangan yang belum pernah membuat kata sandi kembali ke status diundang.
                        $record->forceFill(['status' => $record->password ? 'aktif' : 'diundang', 'blocked_reason' => null])->save();
                        Notification::make()->success()->title("Blokir {$record->name} dibuka.")->send();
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
            'index' => ManageUsers::route('/'),
        ];
    }
}
