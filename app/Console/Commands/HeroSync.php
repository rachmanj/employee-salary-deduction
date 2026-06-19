<?php

namespace App\Console\Commands;

use App\Services\HeroApiService;
use Illuminate\Console\Command;

class HeroSync extends Command
{
    protected $signature = 'hero:sync {--resource= : employees|projects|departments}';

    protected $description = 'Sync master data from ARKA-HERO API';

    public function handle(HeroApiService $heroApiService): int
    {
        $resource = $this->option('resource');

        if ($resource && ! in_array($resource, ['employees', 'projects', 'departments'], true)) {
            $this->error('Invalid resource. Use: employees, projects, or departments');

            return self::FAILURE;
        }

        try {
            $results = $heroApiService->sync($resource);

            foreach ($results as $name => $count) {
                $this->info("Synced {$count} {$name}");
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Sync failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
