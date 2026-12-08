<?php

namespace App\Http\Controllers;

use App\Models\EstimateCategory;
use App\Models\EstimateItem;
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
            'categories' => EstimateCategory::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'sort_order']),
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
        $next = (int) EstimateCategory::query()->max('sort_order') + 1;

        EstimateCategory::query()->create([
            'name' => $name,
            'sort_order' => $next,
        ]);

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
        $itemCount = EstimateItem::query()->where('category_id', $category->id)->count();

        if ($itemCount > 0) {
            throw ValidationException::withMessages([
                'name' => 'This category is used by '.$itemCount.' '
                    .\Illuminate\Support\Str::plural('item', $itemCount)
                    .'. Move those items first.',
            ]);
        }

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

    public function reorder(Request $request)
    {
        $order = $request->input('order', []);

        if (!is_array($order)) {
            abort(422);
        }

        $ids = array_values(array_unique(array_map('intval', $order)));
        $existing = EstimateCategory::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $check = $ids;
        sort($existing);
        sort($check);

        if ($ids === [] || $check !== $existing) {
            abort(422);
        }

        foreach ($ids as $index => $id) {
            EstimateCategory::query()->where('id', $id)->update(['sort_order' => $index + 1]);
        }

        return response()->json(['ok' => true]);
    }
}
