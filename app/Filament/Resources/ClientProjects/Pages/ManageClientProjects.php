<?php

namespace App\Filament\Resources\ClientProjects\Pages;

use App\Filament\Resources\ClientProjects\ClientProjectResource;
use App\Models\ClientProject;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageClientProjects extends ManageRecords
{
    protected static string $resource =
        ClientProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [

            CreateAction::make()
                ->using(function (array $data): ClientProject {

                    return ClientProjectResource::saveProject(
                        new ClientProject(),
                        $data
                    );
                }),

        ];
    }
}
