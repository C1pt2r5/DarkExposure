<?php

namespace App\Filament\Resources\LeakResource\Pages;

use App\Filament\Resources\LeakResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLeak extends EditRecord
{
    protected static string $resource = LeakResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
