<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Enums\PropertyStatus;
use App\Filament\Resources\Properties\PropertyResource;
use App\Models\Property;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListProperties extends ListRecords
{
    protected static string $resource = PropertyResource::class;

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $tab = fn (PropertyStatus $status) => Tab::make($status->label())
            ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status))
            ->badge(Property::where('status', $status)->count() ?: null);

        return [
            'menunggu' => $tab(PropertyStatus::MenungguVerifikasi),
            'aktif' => $tab(PropertyStatus::Aktif),
            'ditolak' => $tab(PropertyStatus::Ditolak),
            'nonaktif' => $tab(PropertyStatus::Nonaktif),
            'draf' => $tab(PropertyStatus::Draf),
            'semua' => Tab::make('Semua'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'menunggu';
    }
}
