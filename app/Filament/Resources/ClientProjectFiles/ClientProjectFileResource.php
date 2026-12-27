<?php

namespace App\Filament\Resources\ClientProjectFiles;

use App\Models\User;
use App\Models\ClientProjectFile;
use App\Filament\Resources\ClientProjectFiles\Pages;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ClientProjectFileResource extends Resource
{
    protected static ?string $model =
        ClientProjectFile::class;

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-folder-open';

    protected static string|\UnitEnum|null $navigationGroup =
        'Client Management';

    protected static ?string $navigationLabel =
        'Project Files';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('id')
                    ->sortable(),

                TextColumn::make('clientProject.client.name')
                    ->label('Client')
                    ->searchable(),

                TextColumn::make('clientProject.title')
                    ->label('Project')
                    ->searchable(),

                TextColumn::make('original_name')
                    ->label('File Name')
                    ->searchable()
                    ->limit(35),

                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string =>
                            ClientProjectFile::CATEGORIES[$state] ?? $state
                    )
                    ->color(fn (string $state): string => match ($state) {
                        'property_photo' => 'success',
                        'floor_plan' => 'info',
                        'design_reference' => 'warning',
                        'document' => 'primary',
                        default => 'gray',
                    }),

                TextColumn::make('size_bytes')
                    ->label('Size')
                    ->formatStateUsing(
                        fn ($state): string =>
                            number_format($state / 1024 / 1024, 2) . ' MB'
                    ),

                TextColumn::make('question_key')
                    ->label('Question')
                    ->placeholder('Independent file')
                    ->toggleable(),

                TextColumn::make('description')
                    ->label('Description')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Uploaded At')
                    ->jalaliDateTime()
                    ->sortable(),

            ])
            ->filters([

                SelectFilter::make('category')
                    ->options(ClientProjectFile::CATEGORIES),

            ])
            ->recordActions([

                Action::make('download')
                    ->label('Download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->authorize(
                        fn (ClientProjectFile $record): bool =>
                        static::canView($record)
                    )
                    ->url(
                        fn (ClientProjectFile $record): string =>
                        route(
                            'admin.project-files.download',
                            ['file' => $record->id],
                            false
                        )
                    ),

            ])
            ->defaultSort('id', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->visibleToDesignTeam()
            ->with([
                'clientProject.client',
            ]);
    }

    public static function canViewAny(): bool
    {
        $user = auth('web')->user();

        return $user instanceof User
            && $user->role === 'admin'
            && $user->is_active
            && parent::canViewAny();
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny()
            && parent::canView($record)
            && ClientProjectFile::query()
                ->visibleToDesignTeam()
                ->whereKey($record->getKey())
                ->exists();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageClientProjectFiles::route('/'),
        ];
    }
}
