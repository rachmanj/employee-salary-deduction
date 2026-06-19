<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Project;
use App\Models\SyncLog;
use App\Services\HeroApiService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SyncController extends Controller
{
    public function index(Request $request)
    {
        $empSearch = $request->input('emp_search');

        return Inertia::render('Admin/Sync', [
            'employeeCount' => Employee::count(),
            'projectCount' => Project::count(),
            'departmentCount' => Department::count(),
            'lastSync' => [
                'employees' => SyncLog::where('resource', 'employees')->latest()->first(),
                'projects' => SyncLog::where('resource', 'projects')->latest()->first(),
                'departments' => SyncLog::where('resource', 'departments')->latest()->first(),
            ],
            'logs' => SyncLog::latest()->limit(20)->get(),
            'heroConfigured' => (bool) config('services.hero.url'),
            'filters' => $request->only(['emp_search', 'emp_page', 'proj_page', 'dept_page', 'tab']),
            'employees' => Employee::query()
                ->when($empSearch, function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('fullname', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
                })
                ->orderBy('fullname')
                ->paginate(15, ['*'], 'emp_page')
                ->withQueryString(),
            'projects' => Project::query()
                ->orderBy('project_code')
                ->paginate(15, ['*'], 'proj_page')
                ->withQueryString(),
            'departments' => Department::query()
                ->orderBy('department_name')
                ->paginate(15, ['*'], 'dept_page')
                ->withQueryString(),
        ]);
    }

    public function store(Request $request, HeroApiService $heroApiService)
    {
        $request->validate([
            'resource' => 'nullable|in:employees,projects,departments',
        ]);

        if (! config('services.hero.url')) {
            return back()->with('error', 'HERO API URL is not configured. Set HERO_API_URL in your .env file.');
        }

        try {
            $results = $heroApiService->sync($request->input('resource'));
            $summary = collect($results)
                ->map(fn ($count, $resource) => "{$resource}: {$count}")
                ->join(', ');

            return back()->with('success', "Sync completed ({$summary}).");
        } catch (\Throwable $e) {
            return back()->with('error', 'Sync failed: '.$e->getMessage());
        }
    }
}
