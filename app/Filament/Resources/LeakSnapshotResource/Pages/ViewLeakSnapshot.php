<?php

namespace App\Filament\Resources\LeakSnapshotResource\Pages;

use App\Filament\Resources\LeakSnapshotResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewLeakSnapshot extends ViewRecord
{
    protected static string $resource = LeakSnapshotResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
