<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ApiKeyController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/ApiKeys', [
            'apiKeys' => ApiKey::with('creator')->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'expires_at' => 'nullable|date|after:now',
        ]);

        $result = ApiKey::generate($validated['name'], $request->user()->id);

        if ($request->filled('expires_at')) {
            $result['model']->update(['expires_at' => $validated['expires_at']]);
        }

        return back()->with([
            'success' => 'API key created.',
            'plain_key' => $result['plain_key'],
        ]);
    }

    public function update(Request $request, ApiKey $apiKey)
    {
        $validated = $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $apiKey->update($validated);

        return back()->with('success', 'API key updated.');
    }

    public function destroy(ApiKey $apiKey)
    {
        $apiKey->delete();

        return back()->with('success', 'API key deleted.');
    }
}
