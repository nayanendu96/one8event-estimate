<?php

namespace App\Http\Controllers;

use App\Models\EstimateCategory;
use App\Models\EstimateItem;
use App\Services\EstimateBridge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());
        $conn = EstimateBridge::connection();

        if ($conn) {
            estimate_ensure_item_table($conn);
            $conn->close();
        }

        $showHidden = (string) $request->query('show_hidden', '') === '1';
        $searchQuery = trim((string) $request->query('q', ''));

        $items = EstimateItem::query()
            ->with('category')
            ->when(!$showHidden, fn ($query) => $query->where('is_hidden', 0))
            ->when($searchQuery !== '', fn ($query) => $query->where('item_name', 'like', '%'.$searchQuery.'%'))
            ->orderBy('item_name')
            ->get();

        return view('items.index', [
            'items' => $items,
            'showHidden' => $showHidden,
            'searchQuery' => $searchQuery,
        ]);
    }

    public function create(Request $request)
    {
        $this->ensureTable();

        return view('items.form', [
            'item' => new EstimateItem(),
            'carry' => $this->carry($request),
            'categories' => $this->categories(),
        ]);
    }

    public function edit(Request $request, int $id)
    {
        $this->ensureTable();

        $item = EstimateItem::query()
            ->where('id', $id)
            ->where('is_hidden', 0)
            ->firstOrFail();

        return view('items.form', [
            'item' => $item,
            'carry' => $this->carry($request),
            'categories' => $this->categories(),
        ]);
    }

    public function save(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());

        $id = (int) $request->input('id', 0);

        if (!Auth::user()->allows($id > 0 ? 'items.update' : 'items.add')) {
            abort(403);
        }
        $itemName = trim((string) $request->input('item_name', ''));
        $unit = trim((string) $request->input('unit', ''));
        $b2bRate = trim((string) $request->input('b2b_rate', ''));
        $d2cRate = trim((string) $request->input('d2c_rate', ''));
        $b2vRate = trim((string) $request->input('b2v_rate', ''));

        $request->merge([
            'item_name' => $itemName,
            'category_id' => (int) $request->input('category_id', 0),
        ]);
        $request->validate([
            'item_name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('estimate_category', 'id')],
        ], [
            'item_name.required' => 'Enter the item name.',
            'category_id.required' => 'Choose a category.',
            'category_id.exists' => 'Choose a category.',
        ]);
        $categoryId = (int) $request->input('category_id');

        $conn = EstimateBridge::connection();

        if (!$conn) {
            abort(500, 'Database connection failed');
        }

        estimate_ensure_item_table($conn);
        $conn->close();

        if ($id > 0) {
            $exists = EstimateItem::query()->where('id', $id)->where('is_hidden', 0)->exists();

            if (!$exists) {
                abort(404, 'Item not found');
            }

            EstimateItem::query()
                ->where('id', $id)
                ->where('is_hidden', 0)
                ->update([
                    'item_name' => $itemName,
                    'category_id' => $categoryId,
                    'unit' => $unit,
                    'b2b_rate' => $b2bRate,
                    'd2c_rate' => $d2cRate,
                    'b2v_rate' => $b2vRate,
                ]);

        } else {
            EstimateItem::query()->create([
                'item_name' => $itemName,
                'category_id' => $categoryId,
                'unit' => $unit,
                'b2b_rate' => $b2bRate,
                'd2c_rate' => $d2cRate,
                'b2v_rate' => $b2vRate,
                'is_hidden' => 0,
            ]);
        }

        return $this->redirectToIndex($request);
    }

    public function hide(Request $request, int $id)
    {
        EstimateBridge::actingAs(Auth::user());

        if (!Auth::user()->allows('items.delete')) {
            abort(403);
        }

        if ($id <= 0) {
            abort(400, 'Invalid request');
        }

        $hidden = EstimateItem::query()
            ->where('id', $id)
            ->where('is_hidden', 0)
            ->update(['is_hidden' => 1]);

        if (!$hidden) {
            abort(404, 'Item not found');
        }

        return $this->redirectToIndex($request);
    }

    public function restore(Request $request, int $id)
    {
        EstimateBridge::actingAs(Auth::user());

        if (!Auth::user()->allows('items.delete')) {
            abort(403);
        }

        if ($id <= 0) {
            abort(400, 'Invalid request');
        }

        $restored = EstimateItem::query()
            ->where('id', $id)
            ->where('is_hidden', 1)
            ->update(['is_hidden' => 0]);

        if (!$restored) {
            abort(404, 'Item not found');
        }

        return $this->redirectToIndex($request);
    }

    private function categories()
    {
        return EstimateCategory::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']);
    }

    private function ensureTable(): void
    {
        $conn = EstimateBridge::connection();

        if ($conn) {
            estimate_ensure_item_table($conn);
            $conn->close();
        }
    }

    private function carry(Request $request): array
    {
        return [
            'show_hidden' => (string) $request->query('show_hidden', '') === '1' ? '1' : '',
            'q' => trim((string) $request->query('q', '')),
        ];
    }

    private function redirectToIndex(Request $request)
    {
        $params = [];

        if ((string) $request->input('show_hidden', '') === '1') {
            $params['show_hidden'] = '1';
        }

        $search = trim((string) $request->input('q', ''));

        if ($search !== '') {
            $params['q'] = $search;
        }

        return redirect()->route('items.index', $params);
    }
}
