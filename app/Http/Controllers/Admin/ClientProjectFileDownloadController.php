<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ClientProjectFile;
use Illuminate\Support\Facades\Storage;

class ClientProjectFileDownloadController extends Controller
{
    public function __invoke(int $file)
    {
        $user = auth('web')->user();

        abort_unless(
            $user instanceof User
            && $user->role === 'admin'
            && $user->is_active,
            403
        );

        $record = ClientProjectFile::query()
            ->visibleToDesignTeam()
            ->findOrFail($file);

        $disk = Storage::disk('project_files');

        abort_unless(
            $disk->exists($record->path),
            404
        );

        return $disk->download(
            $record->path,
            $record->original_name,
            [
                'Content-Type' => 'application/octet-stream',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
