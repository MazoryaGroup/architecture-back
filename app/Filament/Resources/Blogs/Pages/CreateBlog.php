<?php

namespace App\Filament\Resources\Blogs\Pages;

use App\Filament\Resources\Blogs\BlogResource;
use App\Models\Blog;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateBlog extends CreateRecord
{
    protected static string $resource = BlogResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {

            $translations = $data['translations'] ?? [];

            unset($data['translations']);

            $data['user_id'] = auth('web')->id();

            $blog = Blog::create($data);

            BlogResource::saveTranslations(
                $blog,
                $translations
            );

            return $blog;
        });
    }
}
