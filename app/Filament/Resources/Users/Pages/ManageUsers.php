<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add Admin')
                ->modalHeading('Create New Admin')
                ->using(function (array $data): User {

                    $user = new User($data);

                    $user->role = 'admin';
                    $user->is_active = true;

                    $user->save();

                    return $user;
                }),
        ];
    }
}
