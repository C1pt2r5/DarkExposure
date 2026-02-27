<?php

namespace App\Filament\Resources\LeakResource\Pages;

use App\Filament\Resources\LeakResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewLeak extends ViewRecord
{
    protected static string $resource = LeakResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('Generate Report')
                ->icon('heroicon-o-document-text')
                ->color('info')
                ->url(fn($record) => '#'), // Placeholder for PDF generation
        ];
    }
}
