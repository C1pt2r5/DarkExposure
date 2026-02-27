<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TargetResource\Pages;
use App\Models\Target;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Filament\Resources\TargetResource\RelationManagers;
use Illuminate\Database\Eloquent\Builder;

class TargetResource extends Resource
{
    protected static ?string $model = Target::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-crosshair';
    protected static string|\UnitEnum|null $navigationGroup = 'Monitoring';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::whereHas('leaks', fn($q) => $q->where('status', 'new'))->count() ?: null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\Select::make('team_id')
                    ->relationship('team', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),

                Forms\Components\Select::make('type')
                    ->options([
                        'domain' => 'Domain',
                        'email_pattern' => 'Email Pattern',
                        'username' => 'Username',
                        'keyword_phrase' => 'Keyword/Phrase',
                        'bitcoin_address' => 'Bitcoin Address',
                    ])
                    ->required()
                    ->reactive(),

                Forms\Components\TextInput::make('value')
                    ->required()
                    ->placeholder('example.com or @username'),

                Forms\Components\Toggle::make('is_compromised')
                    ->label('Is Compromised')
                    ->onColor('danger')
                    ->offColor('success'),

                Forms\Components\Grid::make()
                    ->schema([
                        Forms\Components\TextInput::make('check_frequency')
                            ->label('Check Frequency (hours)')
                            ->numeric()
                            ->default(24)
                            ->required(),

                        Forms\Components\Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'paused' => 'Paused',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('value')
                    ->searchable()
                    ->copyable()
                    ->description(fn(Target $record) => $record->type),

                Tables\Columns\TextColumn::make('team.name')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                Tables\Columns\TextColumn::make('leaks_count')
                    ->counts('leaks')
                    ->label('Leaks')
                    ->badge()
                    ->color(fn(int $state): string => $state > 0 ? 'danger' : 'success')
                    ->sortable(),

                Tables\Columns\TextColumn::make('last_checked_at')
                    ->dateTime()
                    ->since()
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_compromised')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->color(fn(bool $state): string => $state ? 'danger' : 'success'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type'),
                Tables\Filters\TernaryFilter::make('is_compromised'),
                Tables\Filters\SelectFilter::make('team')
                    ->relationship('team', 'name'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('compromised')
                    ->label('Mark Compromised')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn(Target $record) => $record->update(['is_compromised' => true]))
                    ->hidden(fn(Target $record) => $record->is_compromised),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\KeywordsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTargets::route('/'),
            'create' => Pages\CreateTarget::route('/create'),
            'edit' => Pages\EditTarget::route('/{record}/edit'),
        ];
    }
}
