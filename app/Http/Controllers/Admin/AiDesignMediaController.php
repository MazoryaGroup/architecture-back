<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiDesignResult;
use App\Models\User;
use App\Services\AI\AiDesignMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiDesignMediaController extends Controller
{
    public function __invoke(
        Request $request,
        AiDesignMediaService $media,
        int $result
    ): StreamedResponse {

        $user = $request->user('web');

        abort_unless(
            $user instanceof User
            && $user->role === 'admin'
            && (bool) $user->is_active,
            403
        );

        $record = AiDesignResult::query()
            ->with('job')
            ->findOrFail($result);

        abort_unless(
            Gate::forUser($user)->allows(
                'view',
                $record
            ),
            403
        );

        return $media->response($record);
    }
}
