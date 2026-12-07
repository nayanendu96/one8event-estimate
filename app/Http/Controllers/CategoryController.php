<?php

namespace App\Http\Controllers;

use App\Models\EstimateCategory;
use App\Models\PlanningLine;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index()
    {
        return view('categories.index', [
            'categories' => EstimateCategory::query()->orderBy('id')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return view('categories.form', [
            'category' => new EstimateCategory(),
        ]);
    }

    public function store(Request $request)
    {
        $name = $this->validatedName($request);

        EstimateCategory::query()->create(['name' => $name]);

        return redirect()
            ->route('categories.index')
            ->with('status', $name.' added.');
    }

    public function edit(EstimateCategory $category)
    {
        return view('categories.form', [
            'category' => $category,
        ]);
    }

    public function update(Request $request, EstimateCategory $category)
    {
        $name = $this->validatedName($request, $category->id);
        $category->name = $name;
        $category->save();

        return redirect()
            ->route('categories.index')
            ->with('status', $name.' updated.');
    }

    public function destroy(EstimateCategory $category)
    {
        $vendorCount = Vendor::query()->where('category_id', $category->id)->count();

        if ($vendorCount > 0) {
            throw ValidationException::withMessages([
                'name' => 'This category is used by '.$vendorCount.' '
                    .\Illuminate\Support\Str::plural('vendor', $vendorCount)
                    .'. Reassign those vendors first.',
            ]);
        }

        $planningCount = PlanningLine::query()->where('category_id', $category->id)->count();

        if ($planningCount > 0) {
            throw ValidationException::withMessages([
                'name' => 'This category is used on planning lines. It cannot be deleted.',
            ]);
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('status', $name.' deleted.');
    }

    private function validatedName(Request $request, ?int $ignoreId = null): string
    {
        $name = mb_strtoupper(trim((string) $request->input('name', '')));
        $request->merge(['name' => $name]);

        $unique = Rule::unique('estimate_category', 'name');

        if ($ignoreId !== null) {
            $unique = $unique->ignore($ignoreId);
        }

        $request->validate([
            'name' => ['required', 'string', 'max:120', $unique],
        ], [
            'name.unique' => 'This category already exists.',
        ]);

        return $name;
    }
}
