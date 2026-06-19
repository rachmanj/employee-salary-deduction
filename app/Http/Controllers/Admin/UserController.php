<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('roles')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'project_code' => $user->project_code,
                'roles' => $user->getRoleNames(),
                'is_super_admin' => $user->isSuperAdmin(),
            ]);

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'roles' => $this->assignableRoles(request()->user()),
            'projects' => Project::query()
                ->where('project_status', true)
                ->orderBy('project_code')
                ->get(['project_code', 'project_name'])
                ->map(fn (Project $project) => [
                    'project_code' => $project->project_code,
                    'project_name' => $project->project_name,
                ]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'nullable|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'project_code' => ['nullable', 'string', Rule::exists('projects', 'project_code')->where('project_status', true)],
            'role' => ['required', 'string', Rule::in($this->assignableRoles($request->user()))],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'password' => $validated['password'],
            'project_code' => $validated['project_code'] ?? null,
            'email_verified_at' => now(),
        ]);

        $user->syncRoles([$validated['role']]);

        return back()->with('success', 'User created.');
    }

    public function update(Request $request, User $user)
    {
        if ($user->isSuperAdmin() && ! $request->user()->is($user)) {
            return back()->withErrors(['error' => 'Superadmin cannot be edited by other users.']);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'project_code' => ['nullable', 'string', Rule::exists('projects', 'project_code')->where('project_status', true)],
            'role' => ['required', 'string', Rule::in($this->assignableRoles($request->user(), $user))],
        ]);

        $user->update([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'project_code' => $validated['project_code'] ?? null,
        ]);

        if (! empty($validated['password'])) {
            $user->update(['password' => $validated['password']]);
        }

        if (! $user->isSuperAdmin()) {
            $user->syncRoles([$validated['role']]);
        }

        return back()->with('success', 'User updated.');
    }

    public function destroy(User $user)
    {
        if ($user->isSuperAdmin()) {
            return back()->withErrors(['error' => 'Superadmin cannot be deleted.']);
        }

        $user->delete();

        return back()->with('success', 'User deleted.');
    }

    private function assignableRoles(User $actor, ?User $target = null): array
    {
        $roles = Role::orderBy('name')->pluck('name')->all();

        if (! $actor->isSuperAdmin()) {
            $roles = array_values(array_filter(
                $roles,
                fn (string $role) => $role !== config('roles.super_admin')
            ));
        }

        if ($target?->isSuperAdmin()) {
            $roles = [config('roles.super_admin')];
        }

        return $roles;
    }
}
