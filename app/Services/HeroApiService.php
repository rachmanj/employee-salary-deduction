<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Project;
use App\Models\SyncLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HeroApiService
{
    protected string $baseUrl;

    protected ?string $apiKey;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.hero.url', ''), '/');
        $this->apiKey = config('services.hero.api_key');
    }

    protected function client()
    {
        if ($this->baseUrl === '') {
            throw new \RuntimeException('HERO_API_URL is not configured. Set it in your .env file.');
        }

        $request = Http::acceptJson()->timeout(120);

        if ($this->apiKey) {
            $request = $request->withHeaders(['X-API-Key' => $this->apiKey]);
        }

        return $request;
    }

    public function sync(?string $resource = null): array
    {
        $results = [];

        if ($resource === null || $resource === 'employees') {
            $results['employees'] = $this->upsertEmployees();
        }

        if ($resource === null || $resource === 'projects') {
            $results['projects'] = $this->upsertProjects();
        }

        if ($resource === null || $resource === 'departments') {
            $results['departments'] = $this->upsertDepartments();
        }

        return $results;
    }

    public function upsertEmployees(): int
    {
        $log = SyncLog::create([
            'resource' => 'employees',
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $response = $this->client()->get("{$this->baseUrl}/api/employees/active");

            if (! $response->successful()) {
                throw new \RuntimeException('HERO API employees/active failed: '.$response->status());
            }

            $payload = $response->json();
            $items = $payload['data'] ?? $payload;
            $count = 0;
            $syncedNiks = [];
            $deactivated = 0;

            // All writes for this sync happen in one transaction so the number of
            // commits (and their fsync cost) no longer scales with employee count.
            DB::transaction(function () use ($items, &$count, &$syncedNiks, &$deactivated) {
                foreach ($items as $item) {
                    $nik = $item['nik'] ?? ($item['employee']['nik'] ?? null);
                    if (! $nik) {
                        continue;
                    }

                    Employee::updateOrCreate(
                        ['nik' => $nik],
                        [
                            'hero_employee_id' => ($item['employee']['id'] ?? null),
                            'fullname' => ($item['employee']['fullname'] ?? 'Unknown'),
                            'position_name' => ($item['position']['position_name'] ?? null),
                            'department_name' => ($item['department']['department_name'] ?? null),
                            'project_code' => ($item['project']['project_code'] ?? null),
                            'is_active' => (bool) ($item['is_active'] ?? true),
                            'synced_at' => now(),
                        ]
                    );
                    $syncedNiks[] = $nik;
                    $count++;
                }

                $deactivated = Employee::query()
                    ->where('is_active', true)
                    ->whereNotIn('nik', $syncedNiks)
                    ->update(['is_active' => false, 'synced_at' => now()]);
            });

            $message = $deactivated > 0
                ? "Synced {$count} employees, deactivated {$deactivated}"
                : "Synced {$count} employees";

            $log->update([
                'status' => 'success',
                'records_synced' => $count,
                'message' => $message,
                'finished_at' => now(),
            ]);

            return $count;
        } catch (\Throwable $e) {
            Log::error('HERO employee sync failed', ['error' => $e->getMessage()]);
            $log->update([
                'status' => 'failed',
                'message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }

    public function upsertProjects(): int
    {
        $log = SyncLog::create([
            'resource' => 'projects',
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $response = $this->client()->get("{$this->baseUrl}/api/projects");

            if (! $response->successful()) {
                throw new \RuntimeException('HERO API projects failed: '.$response->status());
            }

            $items = $response->json('data') ?? $response->json();
            $count = 0;

            foreach ($items as $item) {
                if (empty($item['id'])) {
                    continue;
                }

                Project::updateOrCreate(
                    ['hero_project_id' => $item['id']],
                    [
                        'project_code' => $item['project_code'] ?? '',
                        'project_name' => $item['project_name'] ?? $item['project_code'],
                        'project_status' => (bool) ($item['project_status'] ?? true),
                        'synced_at' => now(),
                    ]
                );
                $count++;
            }

            $log->update([
                'status' => 'success',
                'records_synced' => $count,
                'message' => "Synced {$count} projects",
                'finished_at' => now(),
            ]);

            return $count;
        } catch (\Throwable $e) {
            Log::error('HERO project sync failed', ['error' => $e->getMessage()]);
            $log->update([
                'status' => 'failed',
                'message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }

    public function upsertDepartments(): int
    {
        $log = SyncLog::create([
            'resource' => 'departments',
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $response = $this->client()->get("{$this->baseUrl}/api/departments");

            if (! $response->successful()) {
                throw new \RuntimeException('HERO API departments failed: '.$response->status());
            }

            $items = $response->json('data') ?? $response->json();
            $count = 0;

            foreach ($items as $item) {
                if (empty($item['id'])) {
                    continue;
                }

                Department::updateOrCreate(
                    ['hero_department_id' => $item['id']],
                    [
                        'department_name' => $item['department_name'] ?? 'Unknown',
                        'department_status' => (bool) ($item['department_status'] ?? true),
                        'synced_at' => now(),
                    ]
                );
                $count++;
            }

            $log->update([
                'status' => 'success',
                'records_synced' => $count,
                'message' => "Synced {$count} departments",
                'finished_at' => now(),
            ]);

            return $count;
        } catch (\Throwable $e) {
            Log::error('HERO department sync failed', ['error' => $e->getMessage()]);
            $log->update([
                'status' => 'failed',
                'message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }
}
