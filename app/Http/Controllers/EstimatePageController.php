<?php

namespace App\Http\Controllers;

use App\Models\EstimateCategory;
use App\Models\Party;
use App\Services\EstimateBridge;
use App\Services\EstimateMarkup;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EstimatePageController extends Controller
{
    public function home()
    {
        $user = Auth::user();

        if ($user && $user->allows('estimates.list')) {
            return redirect()->route($user->isManager() ? 'estimates.manager' : 'estimates.index');
        }

        if ($user && $user->allowsAny(\App\Support\Access::actions('items'))) {
            return redirect()->route('items.index');
        }

        if ($user && $user->allows('users.manage')) {
            return redirect()->route('users.index');
        }

        if ($user && $user->allowsAny(\App\Support\Access::actions('parties'))) {
            return redirect()->route('parties.index');
        }

        if ($user && $user->allowsAny(array_merge(
            \App\Support\Access::actions('vendors'),
            ['vendors.global_add', 'vendors.global_edit', 'vendors.global_update', 'vendors.global_delete']
        ))) {
            return redirect()->route('vendors.index');
        }

        if ($user && $user->allows('estimates.create')) {
            return redirect()->route('estimate.editor');
        }

        abort(403, 'Your role does not include any pages.');
    }

    public function adminIndex(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());
        $conn = $this->connection();

        $activeTab = estimate_workflow_status_normalize((string) $request->query('tab', 'open'));
        $tabCounts = ['open' => 0, 'accepted' => 0, 'rejected' => 0];
        $allEstimates = [];
        $estimates = [];

        $result = $conn->query(
            'SELECT id, quotation_number, company_name, list_phone, workflow_status, data, grand_total, is_locked, created_at, updated_at
             FROM estimates
             WHERE is_deleted = 0
             ORDER BY updated_at DESC'
        );

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $allEstimates[] = $row;
            }
        }

        foreach ($allEstimates as $estimateRow) {
            $status = estimate_workflow_status_normalize($estimateRow['workflow_status'] ?? 'open');
            $tabCounts[$status]++;
        }

        foreach ($allEstimates as $estimateRow) {
            $status = estimate_workflow_status_normalize($estimateRow['workflow_status'] ?? 'open');
            if ($status === $activeTab) {
                $estimates[] = $estimateRow;
            }
        }

        if ($activeTab === 'accepted' || $activeTab === 'rejected') {
            $estimates = estimate_sort_estimates_by_event_date($estimates);
        }

        $todayIst = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
        $acceptedAmountTotal = 0;

        if ($activeTab === 'accepted') {
            foreach ($estimates as $estimateRow) {
                $acceptedAmountTotal += (float) $estimateRow['grand_total'];
            }
        }

        $conn->close();

        return view('estimates.admin', [
            'activeTab' => $activeTab,
            'tabCounts' => $tabCounts,
            'allEstimates' => $allEstimates,
            'estimates' => $estimates,
            'todayIst' => $todayIst,
            'acceptedAmountTotal' => $acceptedAmountTotal,
            'parties' => $this->quotationParties(),
        ]);
    }

    public function managerIndex(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());
        $conn = $this->connection();

        $activeTab = estimate_workflow_status_normalize((string) $request->query('tab', 'open'));
        $tabCounts = ['open' => 0, 'accepted' => 0, 'rejected' => 0];
        $allEstimates = [];
        $estimates = [];
        $result = $conn->query(
            'SELECT id, quotation_number, company_name, workflow_status, data, created_at, updated_at
             FROM estimates
             WHERE is_deleted = 0
             ORDER BY COALESCE(created_at, updated_at) DESC'
        );

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $allEstimates[] = $row;
            }
        }

        foreach ($allEstimates as $estimateRow) {
            $status = estimate_workflow_status_normalize($estimateRow['workflow_status'] ?? 'open');
            $tabCounts[$status]++;
        }

        foreach ($allEstimates as $estimateRow) {
            $status = estimate_workflow_status_normalize($estimateRow['workflow_status'] ?? 'open');

            if ($status === $activeTab) {
                $estimates[] = $estimateRow;
            }
        }

        if ($activeTab === 'accepted' || $activeTab === 'rejected') {
            $estimates = estimate_sort_estimates_by_event_date($estimates);
        }

        $conn->close();

        return view('estimates.manager', [
            'activeTab' => $activeTab,
            'tabCounts' => $tabCounts,
            'allEstimates' => $allEstimates,
            'estimates' => $estimates,
            'todayIst' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d'),
            'parties' => $this->quotationParties(),
        ]);
    }

    public function editor(Request $request)
    {
        return $this->renderEstimate($request, false);
    }

    public function show(string $id)
    {
        $request = request();
        $request->query->set('id', $id);
        $request->query->set('view', '1');

        return $this->renderEstimate($request, true);
    }

    private function renderEstimate(Request $request, bool $asView)
    {
        $user = Auth::user();

        if (!$user->allows('estimates.list') && !$user->allows('estimates.create')) {
            abort(403);
        }

        if ((string) $request->query('id', '') === '' && !$user->allows('estimates.create')) {
            abort(403);
        }

        EstimateBridge::actingAs($user);
        $isManager = $user->isManager();
        $hideRates = !$user->allows('estimates.rates');
        $isAdmin = $user->allows('estimates.calculator');
        $conn = $this->connection();

        $estimateId = $this->estimateId($request->query('id', ''));
        $estimateData = [];
        $estimateLocked = false;
        $estimateUpdatedAt = '';
        $quotationNumber = '';
        $listPhone = '';
        $workflowStatus = 'open';
        $projectOwner = '';
        $isSpectator = false;
        $editTokenFromUrl = estimate_normalize_edit_token((string) $request->query('edit', ''));
        $forceView = (string) $request->query('view', '') === '1';

        if ($estimateId !== '') {
            $stmt = $conn->prepare(
                'SELECT data, is_locked, updated_at, edit_token, edit_token_expires, quotation_number, list_phone, workflow_status
                 FROM estimates
                 WHERE id = ? AND is_deleted = 0'
            );

            if ($stmt) {
                $stmt->bind_param('s', $estimateId);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result ? $result->fetch_assoc() : null;
                $stmt->close();

                if (!$row) {
                    $conn->close();

                    if ($asView) {
                        abort(404);
                    }

                    return redirect()->to(url('/estimate'));
                }

                $decoded = json_decode($row['data'], true);
                $estimateData = is_array($decoded) ? $decoded : [];
                $estimateLocked = (int) $row['is_locked'] === 1;
                $estimateUpdatedAt = estimate_normalize_updated_at($row['updated_at'] ?? '');
                $quotationNumber = trim((string) ($row['quotation_number'] ?? ''));
                $listPhone = trim((string) ($row['list_phone'] ?? ''));
                $workflowStatus = estimate_workflow_status_normalize($row['workflow_status'] ?? 'open');
                $projectOwner = estimate_extract_project_owner($row['data'] ?? '');

                if ($asView || $forceView || $editTokenFromUrl === '') {
                    $isSpectator = true;
                } else {
                    $isSpectator = !estimate_verify_edit_token($conn, $estimateId, $editTokenFromUrl);
                }
            }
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

        if (!$hideRates && !empty($estimateData)) {
            $estimateData = estimate_rebuild_financial_fields($estimateData, $estimateData, $conn, $estimateLocked);
        } elseif ($hideRates && !empty($estimateData)) {
            $estimateData = estimate_strip_financial_fields($estimateData);
        }

        if (!empty($estimateData)) {
            $estimateData = estimate_enrich_b2v_rates($estimateData, $conn);
        }

        $todayIst = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('d/m/Y');
        $defaultQuotationDate = $estimateId === '' ? $todayIst : '';
        $conn->close();

        $bodyClasses = [];

        if ($estimateLocked) {
            $bodyClasses[] = 'estimate-locked';
        }

        if ($hideRates) {
            $bodyClasses[] = 'manager-view';
        }

        if ($isSpectator || $estimateLocked || $asView) {
            $bodyClasses[] = 'estimate-spectator';
        }

        if ($asView) {
            $bodyClasses[] = 'quotation-view';

            if ($estimateId === '') {
                abort(404);
            }
        }

        return view($asView ? 'estimates.view' : 'estimates.editor', [
            'isManager' => $isManager,
            'isAdmin' => $isAdmin,
            'hideRates' => $hideRates,
            'canLock' => $user->allows('estimates.lock'),
            'canCreate' => $user->allows('estimates.create'),
            'canList' => $user->allows('estimates.list'),
            'canVendor' => $user->allows('vendor.view'),
            'estimateId' => $estimateId,
            'estimateData' => $estimateData,
            'estimateLocked' => $estimateLocked,
            'estimateUpdatedAt' => $estimateUpdatedAt,
            'isSpectator' => $isSpectator,
            'editTokenFromUrl' => $editTokenFromUrl,
            'categories' => $categories,
            'groupHtml' => EstimateMarkup::renderEstimateGroup($categories, $hideRates),
            'defaultQuotationDate' => $defaultQuotationDate,
            'appBase' => EstimateBridge::publicBasePath(),
            'bodyClass' => implode(' ', $bodyClasses),
            'brandHtml' => estimate_company_brand_html(),
            'canEdit' => $user->allows('estimates.create') && !$estimateLocked,
            'quotationNumber' => $quotationNumber,
            'listPhone' => $listPhone,
            'workflowStatus' => $workflowStatus,
            'projectOwner' => $projectOwner,
            'canFields' => $user->allows('estimates.fields'),
            'canStatus' => $user->allows('estimates.status'),
            'parties' => Party::query()
                ->orderBy('business_name')
                ->get(['id', 'business_name', 'current_address', 'gst_address'])
                ->map(fn (Party $party) => [
                    'id' => $party->id,
                    'name' => $party->business_name,
                    'address' => $party->current_address ?: ($party->gst_address ?: ''),
                ])
                ->values(),
        ]);
    }

    public function lock(Request $request, string $id)
    {
        EstimateBridge::actingAs(Auth::user());

        if (!Auth::user()->allows('estimates.lock')) {
            abort(403);
        }

        $id = $this->estimateId($id);
        $locked = (int) $request->input('locked', -1);

        if ($id === '' || ($locked !== 0 && $locked !== 1)) {
            abort(400, 'Invalid request');
        }

        $conn = $this->connection();

        if ($locked === 1) {
            $fetchStmt = $conn->prepare('SELECT data FROM estimates WHERE id = ? AND is_deleted = 0');

            if (!$fetchStmt) {
                $conn->close();
                abort(500, 'Query preparation failed');
            }

            $fetchStmt->bind_param('s', $id);
            $fetchStmt->execute();
            $fetchResult = $fetchStmt->get_result();
            $fetchRow = $fetchResult ? $fetchResult->fetch_assoc() : null;
            $fetchStmt->close();

            if (!$fetchRow) {
                $conn->close();
                abort(404, 'Quotation not found');
            }

            $decoded = json_decode($fetchRow['data'], true);
            $data = is_array($decoded) ? $decoded : [];
            $data = estimate_rebuild_financial_fields($data, $data, $conn, true);
            $grandTotal = estimate_calculate_grand_total($data);
            $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);

            if ($jsonData === false) {
                $conn->close();
                abort(500, 'Could not encode estimate data');
            }

            $stmt = $conn->prepare(
                'UPDATE estimates
                 SET is_locked = 1, data = ?, grand_total = ?
                 WHERE id = ? AND is_deleted = 0'
            );

            if (!$stmt) {
                $conn->close();
                abort(500, 'Query preparation failed');
            }

            $stmt->bind_param('sds', $jsonData, $grandTotal, $id);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conn->prepare('UPDATE estimates SET is_locked = 0 WHERE id = ? AND is_deleted = 0');

            if (!$stmt) {
                $conn->close();
                abort(500, 'Query preparation failed');
            }

            $stmt->bind_param('s', $id);
            $stmt->execute();
            $stmt->close();
        }

        $conn->close();

        return $this->redirectAfterAction($request, $id);
    }

    public function copy(Request $request, string $id)
    {
        EstimateBridge::actingAs(Auth::user());

        if (!Auth::user()->allows('estimates.copy')) {
            abort(403);
        }

        $id = $this->estimateId($id);

        if ($id === '') {
            abort(400, 'Invalid request');
        }

        $conn = $this->connection();

        $stmt = $conn->prepare(
            'SELECT data, company_name, project_type, grand_total
             FROM estimates
             WHERE id = ? AND is_deleted = 0'
        );

        if (!$stmt) {
            $conn->close();
            abort(500, 'Query preparation failed');
        }

        $stmt->bind_param('s', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            $conn->close();
            abort(404, 'Quotation not found');
        }

        $newId = bin2hex(random_bytes(8));
        $companyName = trim((string) $row['company_name']);
        $projectType = trim((string) $row['project_type']);
        $grandTotal = (float) $row['grand_total'];
        $data = (string) $row['data'];

        if ($companyName !== '') {
            $companyName .= ' (Copy)';
        }

        $insert = $conn->prepare(
            'INSERT INTO estimates (id, data, company_name, project_type, grand_total, is_locked)
             VALUES (?, ?, ?, ?, ?, 0)'
        );

        if (!$insert) {
            $conn->close();
            abort(500, 'Insert preparation failed');
        }

        $insert->bind_param('ssssd', $newId, $data, $companyName, $projectType, $grandTotal);
        $insert->execute();
        $insert->close();

        estimate_assign_quotation_number($conn, $newId);

        $lockResult = estimate_acquire_edit_lock($conn, $newId);
        $conn->close();

        if ($request->input('redirect') === 'manager') {
            return redirect()->route('estimates.manager');
        }

        $url = url('/estimate?id='.rawurlencode($newId));

        if (!empty($lockResult['edit_token'])) {
            $url .= '&edit='.rawurlencode($lockResult['edit_token']);
        }

        return redirect()->to($url);
    }

    public function destroy(Request $request, string $id)
    {
        EstimateBridge::actingAs(Auth::user());

        if (!Auth::user()->allows('estimates.delete')) {
            abort(403);
        }

        $id = $this->estimateId($id);

        if ($id === '') {
            abort(400, 'Invalid request');
        }

        $conn = $this->connection();
        $check = $conn->prepare('SELECT is_locked, is_deleted FROM estimates WHERE id = ?');

        if (!$check) {
            $conn->close();
            abort(500, 'Query preparation failed');
        }

        $check->bind_param('s', $id);
        $check->execute();
        $result = $check->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $check->close();

        if (!$row || (int) $row['is_deleted'] === 1) {
            $conn->close();
            abort(404, 'Quotation not found');
        }

        if ((int) $row['is_locked'] === 1) {
            $conn->close();
            abort(403, 'Locked quotations cannot be deleted');
        }

        if (!estimate_soft_delete($conn, $id)) {
            $conn->close();
            abort(403, 'Quotation could not be deleted');
        }

        $conn->close();

        return $this->redirectAfterAction($request, $id);
    }

    private function connection(): \mysqli
    {
        EstimateBridge::boot();
        $conn = estimate_db_connect();

        if (!$conn) {
            abort(500, 'Database connection failed.');
        }

        estimate_ensure_table($conn);

        return $conn;
    }

    private function quotationParties(): array
    {
        return Party::query()
            ->orderBy('business_name')
            ->pluck('business_name')
            ->map(fn ($name) => trim((string) $name))
            ->filter(fn ($name) => $name !== '')
            ->unique(fn ($name) => mb_strtolower($name))
            ->values()
            ->all();
    }

    private function estimateId($value): string
    {
        return preg_replace('/[^a-f0-9]/', '', strtolower((string) $value));
    }

    private function redirectAfterAction(Request $request, string $id)
    {
        if ($request->input('redirect') === 'editor') {
            return redirect()->to(url('/estimate?id='.rawurlencode($id)));
        }

        $tab = estimate_workflow_status_normalize((string) $request->input('tab', 'open'));

        return redirect()->route('estimates.index', ['tab' => $tab]);
    }
}
