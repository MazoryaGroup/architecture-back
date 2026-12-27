<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\ClientProject;
use App\Models\Consultation;
use App\Observers\ClientProjectObserver;
use App\Observers\ConsultationObserver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        ClientProject::observe(ClientProjectObserver::class);

        Consultation::observe(ConsultationObserver::class);
    }
}
