<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TeamResource\Pages;
use App\Models\Team;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Services\LeakReportGenerator;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;

class TeamResource extends Resource
{
    protected static ?string $model = Team::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationLabel = 'Tenants (Teams)';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('General Information')
                    ->schema([
                        TextInput::make('name')->required(),
                        TextInput::make('company')->required(),
                        TextInput::make('email')->email()->required(),
                    ])->columns(2),

                Section::make('White-Labeling & Branding')
                    ->schema([
                        Toggle::make('is_white_labeled')->label('Enterprise White-Label Mode'),
                        TextInput::make('custom_domain')->placeholder('your-portal.onion'),
                        FileUpload::make('custom_logo_url')->label('Portal Logo'),
                        TextInput::make('custom_email_from')->placeholder('security@yourbrand.com'),
                    ])->columns(2),

                Section::make('Subscription Status')
                    ->schema([
                        TextInput::make('stripe_id')->disabled()->label('Stripe Customer ID'),
                        TextInput::make('status')->disabled(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('company')->searchable(),
                TextColumn::make('custom_domain')->label('Onion URL')->copyable(),
                IconColumn::make('is_white_labeled')->boolean(),
                TextColumn::make('status')->badge(),
                TextColumn::make('leaks_count')->counts('leaks')->label('Total Leaks'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('generateMagicLink')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->action(fn(Team $record) => Notification::make()->title('Link Generated')->body($record->generateMagicLink())->send()),
                Tables\Actions\Action::make('downloadPdfReport')
                    ->label('Download PDF Report')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success')
                    ->action(function (Team $record) {
                        $path = (new LeakReportGenerator())->generate($record);
                        return response()->download(storage_path('app/public/' . $path));
                    }),
                Tables\Actions\Action::make('downloadEvidenceZip')
                    ->label('Download Evidence ZIP')
                    ->icon('heroicon-o-archive-box-arrow-down')
                    ->color('primary')
                    ->action(function (Team $record) {
                        $path = (new LeakReportGenerator())->generateEvidencePackage($record);
                        return response()->download(storage_path('app/public/' . $path));
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeams::route('/'),
            'create' => Pages\CreateTeam::route('/create'),
            'edit' => Pages\EditTeam::route('/{record}/edit'),
        ];
    }
}
