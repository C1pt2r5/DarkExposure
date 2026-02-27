<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LeakSnapshotResource\Pages;
use App\Models\LeakSnapshot;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeakSnapshotResource extends Resource
{
    protected static ?string $model = LeakSnapshot::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-camera';
    protected static string|\UnitEnum|null $navigationGroup = 'Evidence';
    protected static ?string $modelLabel = 'Leak Screenshot';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\FileUpload::make('path')
                    ->image()
                    ->required()
                    ->columnSpanFull()
                    ->label('Image'),

                Forms\Components\Textarea::make('ocr_text')
                    ->rows(10)
                    ->columnSpanFull()
                    ->label('OCR Text Content'),

                Forms\Components\Select::make('leakable_type')
                    ->label('Linked To')
                    ->disabled(),

                Forms\Components\TextInput::make('leakable_id')
                    ->label('ID')
                    ->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('path')
                    ->height(100)
                    ->width(100)
                    ->circular(false) // square
                    ->extraImgAttributes(['loading' => 'lazy']),

                Tables\Columns\TextColumn::make('ocr_text')
                    ->limit(50)
                    ->searchable()
                    ->description(fn(LeakSnapshot $record) => $record->url),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Captured At'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('Process OCR')
                    ->icon('heroicon-o-eye')
                    ->action(fn($record) => $record->update(['ocr_text' => 'Processed text...'])), // Placeholder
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeakSnapshots::route('/'),
            // 'create' => Pages\CreateLeakSnapshot::route('/create'),
            'view' => Pages\ViewLeakSnapshot::route('/{record}'),
        ];
    }
}
