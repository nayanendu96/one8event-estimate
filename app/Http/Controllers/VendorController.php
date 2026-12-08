<?php

namespace App\Http\Controllers;

use App\Models\EstimateCategory;
use App\Services\EstimateBridge;
use App\Services\EstimateMarkup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VendorController extends Controller
{
    public function show(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());

        $estimateData = [];

        if ($request->isMethod('post') && $request->has('data')) {
            $decoded = json_decode((string) $request->input('data'), true);
            $estimateData = is_array($decoded) ? $decoded : [];
        }

        if (empty($estimateData['groups']) || !is_array($estimateData['groups'])) {
            return redirect()->to(url(estimate_is_manager() ? '/manager/estimates' : '/estimates'));
        }

        $categories = EstimateCategory::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'sort_order'])
            ->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'sort' => (int) $category->sort_order,
            ])
            ->all();

        return view('estimates.vendor', [
            'estimateData' => $estimateData,
            'categories' => $categories,
            'groupHtml' => EstimateMarkup::renderVendorGroup($categories),
            'appBase' => EstimateBridge::publicBasePath(),
        ]);
    }

    public function export(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());

        $raw = (string) $request->input('data', '');

        if ($raw === '') {
            $payload = $request->json()->all();
            $data = is_array($payload) && isset($payload['data']) ? $payload['data'] : $payload;
        } else {
            $data = json_decode($raw, true);
        }

        if (!is_array($data) || empty($data['groups'])) {
            abort(400, 'Invalid vendor requirement data');
        }

        $categories = [];

        foreach (EstimateCategory::query()->orderBy('id')->get(['id', 'name']) as $category) {
            $categories[(string) $category->id] = (string) $category->name;
        }

        $data['rateMode'] = 'b2v';
        vendor_requirement_export_xlsx($data, $categories);
        exit;
    }
}
