<?php

namespace App\Http\Controllers;

use App\Models\EstimateCategory;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return view('categories.index', [
            'categories' => EstimateCategory::query()->orderBy('id')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $name = mb_strtoupper(trim((string) $request->input('name', '')));

        $request->merge(['name' => $name]);

        $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $alreadyExists = EstimateCategory::query()->where('name', $name)->exists();

        if ($alreadyExists) {
            return back()
                ->withInput()
                ->withErrors(['name' => 'This category already exists.']);
        }

        EstimateCategory::query()->create(['name' => $name]);

        return redirect()
            ->route('categories.index')
            ->with('status', $name.' added.');
    }
}
