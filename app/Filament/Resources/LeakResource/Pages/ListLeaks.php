<?php

namespace App\Filament\Resources\LeakResource\Pages;

use App\Filament\Resources\LeakResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLeaks extends ListRecords
{
    protected static string $resource = LeakResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
