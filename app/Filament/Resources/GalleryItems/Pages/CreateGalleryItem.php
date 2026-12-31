<?php

namespace App\Filament\Resources\GalleryItems\Pages;

use App\Filament\Resources\GalleryItems\GalleryItemResource;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Throwable;

class CreateGalleryItem extends CreateRecord
{
    protected static string $resource =
        GalleryItemResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $files = $data['image_path'] ?? [];

        if (!is_array($files) || empty($files)) {

            throw new RuntimeException(
                'No images selected.'
            );
        }

        $paths = [];

        try {

            foreach ($files as $file) {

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

            return DB::transaction(function () use (
                $data,
                $paths
            ) {

                $category = GalleryCategory::query()
                    ->lockForUpdate()
                    ->findOrFail($data['gallery_category_id']);

                $sortOrder = (int) GalleryItem::query()
                    ->where('gallery_category_id', $category->id)
                    ->max('sort_order');

                $first = null;

                foreach ($paths as $path) {

                    $record = GalleryItem::create([

                        'gallery_category_id' => $category->id,

                        'image_path' => $path,

                        'is_active' =>
                            (bool) ($data['is_active'] ?? false),

                        'sort_order' => ++$sortOrder,

                    ]);

                    $first ??= $record;
                }

                return $first;
            });

        } catch (Throwable $exception) {

            Storage::disk('api_public')->delete($paths);

            throw $exception;
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
