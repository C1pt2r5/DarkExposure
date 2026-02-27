<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LeakResource\Pages;
use App\Models\Leak;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Filament\Resources\LeakResource\RelationManagers;
use Illuminate\Database\Eloquent\Builder;

class LeakResource extends Resource
{
    protected static ?string $model = Leak::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-exclamation';
    protected static string|\UnitEnum|null $navigationGroup = 'Monitoring';
    protected static ?int $navigationSort = 0;

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'new')->count() ?: null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\Tabs::make('Leak Details')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Summary')
                            ->schema([
                                Forms\Components\Placeholder::make('summary_text')
                                    ->content(fn($record) => $record->summary ?? 'No summary available yet. Click "Generate Summary" to create one.'),

                                Forms\Components\Section::make('Risk Factors')
                                    ->schema([
                                        Forms\Components\TextInput::make('risk_score')
                                            ->disabled()
                                            ->suffix('/100'),

                                        Forms\Components\TagsInput::make('targets_hit')
                                            ->disabled(),

                                        Forms\Components\Toggle::make('has_credentials'),
                                        Forms\Components\Toggle::make('has_db_dump')
                                            ->label('Database Dump'),
                                        Forms\Components\Toggle::make('has_source_code'),
                                    ])->columns(2),
                            ]),

                        Forms\Components\Tabs\Tab::make('Original Post')
                            ->schema([
                                Forms\Components\Textarea::make('content')
                                    ->rows(10)
                                    ->disabled(),
                                Forms\Components\TextInput::make('source_url')
                                    ->url()
                                    ->suffixIcon('heroicon-m-globe-alt'),
                            ]),

                        Forms\Components\Tabs\Tab::make('Screenshots & Files')
                            ->schema([
                                // Placeholder for Spatie Media Library or polymorphic relation
                                Forms\Components\Repeater::make('snapshots')
                                    ->relationship()
                                    ->schema([
                                        Forms\Components\FileUpload::make('path')
                                            ->image(),
                                        Forms\Components\TextInput::make('ocr_text'),
                                    ]),
                            ]),
                    ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(40)
                    ->weight('bold')
                    ->description(fn(Leak $record) => $record->source_forum ?? $record->source_type),

                Tables\Columns\TextColumn::make('risk_score')
                    ->badge()
                    ->color(fn(int $state): string => match (true) {
                        $state >= 80 => 'danger',
                        $state >= 50 => 'warning',
                        default => 'success',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('team.name')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('discovered_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Found At'),

                Tables\Columns\IconColumn::make('has_screenshots')
                    ->boolean()
                    ->trueIcon('heroicon-o-photo')
                    ->falseIcon('heroicon-o-x-circle'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'new' => 'danger',
                        'investigating' => 'warning',
                        'resolved' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status'),
                Tables\Filters\Filter::make('high_risk')
                    ->query(fn(Builder $query): Builder => $query->where('risk_score', '>=', 70)),
                Tables\Filters\TernaryFilter::make('has_credentials'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('analyze')
                    ->label('Analyze AI')
                    ->icon('heroicon-o-sparkles')
                    ->action(fn(Leak $record) => $record->update(['summary' => 'Analysis pending...'])), // Placeholder
                Tables\Actions\Action::make('downloadIncidentReport')
                    ->label('Download Incident Report')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success')
                    ->action(function (Leak $record) {
                        $path = (new \App\Services\LeakReportGenerator())->generateForSingleLeak($record);
                        return response()->download(storage_path('app/public/' . $path));
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('export_pdf')
                        ->label('Export Report')
                        ->icon('heroicon-o-document-arrow-down')
                        ->action(fn($records) => redirect('#')), // Placeholder
                    Tables\Actions\BulkAction::make('notify_team')
                        ->label('Notify Teams')
                        ->icon('heroicon-o-envelope')
                        ->requiresConfirmation()
                        ->action(fn($records) => $records->each(fn($l) => dispatch(new \App\Jobs\SendLeakAlertJob($l)))),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            // RelationManagers\SnapshotsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeaks::route('/'),
            // 'create' => Pages\CreateLeak::route('/create'),
            'edit' => Pages\EditLeak::route('/{record}/edit'),
            'view' => Pages\ViewLeak::route('/{record}'), // Added view page
        ];
    }
}
