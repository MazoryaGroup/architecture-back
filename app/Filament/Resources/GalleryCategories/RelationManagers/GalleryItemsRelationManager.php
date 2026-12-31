<?php


namespace App\Filament\Resources\GalleryCategories\RelationManagers;

use App\Models\GalleryItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Table;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Throwable;

class GalleryItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Gallery Images';

    public function form(Schema $schema): Schema
    {
        return $schema->components([

            Toggle::make('is_active')
                ->label('Published'),

            TextInput::make('sort_order')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->required(),

        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([

                ImageColumn::make('image_path')
                    ->label('Image')
                    ->disk('api_public')
                    ->visibility('public')
                    ->width(120)
                    ->height(90),

                IconColumn::make('is_active')
                    ->label('Published')
                    ->boolean(),

                TextColumn::make('sort_order')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),

            ])
            ->headerActions([

                Action::make('uploadImages')
                    ->label('Upload Images')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->schema([

                        FileUpload::make('images')
                            ->label('Images')
                            ->multiple()
                            ->image()
                            ->reorderable()
                            ->maxFiles(20)
                            ->maxParallelUploads(3)
                            ->maxSize(10240)
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                            ])
                            ->storeFiles(false)
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Publish Images')
                            ->default(false),

                    ])
                    ->action(function (array $data): void {

                        $category = $this->getOwnerRecord();

                        $paths = [];

                        try {

                            foreach ($data['images'] as $file) {

                                if (!$file instanceof TemporaryUploadedFile) {

                                    throw new RuntimeException(
                                        'Invalid uploaded file.'
                                    );
                                }

                                $path = $file->storePublicly(
                                    'gallery',
                                    'api_public'
                                );

                                if (!$path) {

                                    throw new RuntimeException(
                                        'Image storage failed.'
                                    );
                                }

                                $paths[] = $path;
                            }

                            DB::transaction(function () use (
                                $category,
                                $paths,
                                $data
                            ) {

                                $lockedCategory = $category
                                    ->newQuery()
                                    ->lockForUpdate()
                                    ->findOrFail($category->id);

                                $sortOrder = (int)$lockedCategory
                                    ->items()
                                    ->max('sort_order');

                                foreach ($paths as $path) {

                                    $lockedCategory->items()->create([

                                        'image_path' => $path,

                                        'is_active' =>
                                            (bool)($data['is_active'] ?? false),

                                        'sort_order' => ++$sortOrder,

                                    ]);
                                }

                            });

                        } catch (Throwable $exception) {

                            Storage::disk('api_public')->delete($paths);

                            throw $exception;
                        }

                        Notification::make()
                            ->title('Images uploaded successfully')
                            ->success()
                            ->send();

                    }),

            ])
            ->recordActions([

                EditAction::make(),

                DeleteAction::make()
                    ->label('Remove')
                    ->requiresConfirmation()
                    ->after(function (GalleryItem $record): void {

                        $path = $record->image_path;

                        DB::afterCommit(function () use ($path) {

                            if (
                                preg_match(
                                    '~^gallery/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~i',
                                    $path
                                )
                                && !GalleryItem::query()
                                    ->where('image_path', $path)
                                    ->exists()
                            ) {

                                Storage::disk('api_public')->delete($path);
                            }

                        });

                    }),

            ])
            ->defaultSort('sort_order', 'asc');
    }
}
