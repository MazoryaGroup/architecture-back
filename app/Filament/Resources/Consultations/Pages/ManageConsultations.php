<?php

namespace App\Filament\Resources\Consultations\Pages;

use App\Filament\Resources\Consultations\ConsultationResource;
use App\Models\Consultation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageConsultations extends ManageRecords
{
    protected static string $resource =
        ConsultationResource::class;

    protected function getHeaderActions(): array
    {
        return [

            CreateAction::make()
                ->using(function (array $data): Consultation {

                    return ConsultationResource::saveConsultation(
                        new Consultation(),
                        $data
                    );
                }),

        ];
    }
}
