<?php

namespace App\Jobs;

use App\Services\HeroApiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class HeroSyncJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public ?string $resource = null) {}

    public function handle(HeroApiService $heroApiService): void
    {
        $heroApiService->sync($this->resource);
    }
}
