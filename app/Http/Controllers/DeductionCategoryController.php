<?php

namespace App\Http\Controllers;

use App\Models\DeductionCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DeductionCategoryController extends Controller
{
    public function index()
    {
        return Inertia::render('Deductions/Categories', [
            'categories' => DeductionCategory::orderBy('sort_order')->orderBy('name')->get(),
            'typeLabels' => DeductionCategory::typeLabels(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:on_slip,off_slip_personal,off_slip_cooperative',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        DeductionCategory::create([
            ...$validated,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return back()->with('success', 'Category created.');
    }

    public function update(Request $request, DeductionCategory $deductionCategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:on_slip,off_slip_personal,off_slip_cooperative',
            'is_active' => 'required|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $deductionCategory->update($validated);

        return back()->with('success', 'Category updated.');
    }

    public function destroy(DeductionCategory $deductionCategory)
    {
        $deductionCategory->delete();

        return back()->with('success', 'Category deleted.');
    }
}
