<?php

namespace App\Filament\Widgets;

use App\Models\Leak;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestLeaksWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Latest High Risk Activity';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Leak::query()
                    ->where('status', 'new')
                    ->latest('discovered_at')
                    ->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->limit(40)
                    ->description(fn(Leak $record) => $record->source_type),

                Tables\Columns\TextColumn::make('client.name')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('severity')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'critical' => 'danger',
                        'high' => 'warning',
                        'medium' => 'info',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('risk_score')
                    ->badge()
                    ->color(fn(int $state): string => match (true) {
                        $state >= 80 => 'danger',
                        $state >= 50 => 'warning',
                        default => 'success',
                    }),

                Tables\Columns\TextColumn::make('discovered_at')
                    ->dateTime()
                    ->since(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->url(fn(Leak $record) => \App\Filament\Resources\LeakResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
