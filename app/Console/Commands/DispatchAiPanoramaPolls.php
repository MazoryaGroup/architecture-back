<?php

namespace App\Console\Commands;

use App\Jobs\PollAiPanoramaJob;
use App\Models\AiDesignJob;
use Illuminate\Console\Command;

class DispatchAiPanoramaPolls extends Command
{
    protected $signature = 'ai:poll-skybox';

    protected $description =
        'Check processing Skybox panorama jobs';

    public function handle(): int
    {
        $count = 0;

        AiDesignJob::query()
            ->where('type', 'panorama')
            ->where('provider', 'skybox')
            ->where('status', 'processing')
            ->whereNotNull('provider_job_id')
            ->select('id')
            ->chunkById(100, function ($jobs) use (&$count) {

                foreach ($jobs as $job) {

                    PollAiPanoramaJob::dispatch($job->id)
                        ->onConnection('database')
                        ->onQueue('ai-design-poll');

                    $count++;
                }
            });

        $this->info("Panorama jobs selected: {$count}");

        return self::SUCCESS;
    }
}
