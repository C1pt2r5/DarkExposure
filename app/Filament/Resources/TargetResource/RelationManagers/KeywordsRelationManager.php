<?php

namespace App\Filament\Resources\TargetResource\RelationManagers;

use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class KeywordsRelationManager extends RelationManager
{
    protected static string $relationship = 'keywords';

    protected static ?string $recordTitleAttribute = 'keyword';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\TextInput::make('keyword')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Select::make('priority')
                    ->options([
                        1 => 'Low',
                        2 => 'Normal',
                        3 => 'High',
                        4 => 'Critical',
                        5 => 'URGENT',
                    ])
                    ->default(2)
                    ->required(),

                Forms\Components\Toggle::make('case_sensitive')
                    ->label('Case Sensitive'),

                Forms\Components\Toggle::make('exact_match')
                    ->label('Exact Match'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('keyword')
            ->columns([
                Tables\Columns\TextColumn::make('keyword')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('priority')
                    ->badge()
                    ->color(fn(int $state): string => match ($state) {
                        5 => 'danger',
                        4 => 'warning',
                        3 => 'info',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\IconColumn::make('case_sensitive')
                    ->boolean(),
                Tables\Columns\IconColumn::make('exact_match')
                    ->boolean(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
