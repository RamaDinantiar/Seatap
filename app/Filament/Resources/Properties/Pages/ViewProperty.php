<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Enums\PropertyStatus;
use App\Filament\Resources\Properties\PropertyResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewProperty extends ViewRecord
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('public')->label('Halaman publik')->color('gray')
                ->url(fn () => route('property.show', $this->getRecord()), true)
                ->visible(fn () => $this->getRecord()->getAttribute('status') === PropertyStatus::Aktif),
            ...PropertyResource::reviewActions(),
        ];
    }
}
