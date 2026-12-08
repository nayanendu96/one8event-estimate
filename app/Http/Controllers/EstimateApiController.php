<?php

namespace App\Http\Controllers;

use App\Services\EstimateBridge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EstimateApiController extends Controller
{
    public function save(Request $request)
    {
        if (!Auth::user()->allows('estimates.create')) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        EstimateBridge::actingAs(Auth::user());

        $payload = $request->json()->all();

        if (!is_array($payload) || $payload === []) {
            $payload = $request->all();
        }

        $id = $this->estimateId($payload['id'] ?? '');
        $data = $payload['data'] ?? null;
        $editToken = isset($payload['edit_token']) ? (string) $payload['edit_token'] : '';
        $expectedUpdatedAt = isset($payload['expected_updated_at']) ? trim((string) $payload['expected_updated_at']) : '';

        if (!is_array($data)) {
            return response()->json(['error' => 'Missing estimate data'], 400);
        }

        $companyName = isset($payload['company_name']) ? trim((string) $payload['company_name']) : '';
        $grandTotal = isset($payload['grand_total']) ? (float) $payload['grand_total'] : 0;

        $conn = EstimateBridge::connection();

        if (!$conn) {
            return response()->json(['error' => 'Database connection failed'], 500);
        }

        estimate_ensure_table($conn);

        if (!estimate_has_items($data)) {
            if ($id !== '') {
                estimate_soft_delete($conn, $id);
            }

            $conn->close();

            return response()->json([
                'success' => true,
                'skipped' => true,
                'deleted' => $id !== '',
            ]);
        }

        $isNew = $id === '';

        if ($isNew) {
            $id = bin2hex(random_bytes(8));
        } elseif (!estimate_verify_edit_token($conn, $id, $editToken)) {
            $conn->close();

            return response()->json(['error' => 'Edit permission required. Open in view mode or take edit control first.'], 403);
        }

        $lockStmt = $conn->prepare('SELECT is_locked, updated_at FROM estimates WHERE id = ? AND is_deleted = 0');

        if ($lockStmt) {
            $lockStmt->bind_param('s', $id);
            $lockStmt->execute();
            $lockResult = $lockStmt->get_result();
            $lockRow = $lockResult ? $lockResult->fetch_assoc() : null;
            $lockStmt->close();

            if (!$isNew && !$lockRow) {
                $conn->close();

                return response()->json(['error' => 'Estimate not found'], 404);
            }

            if ($lockRow && (int) $lockRow['is_locked'] === 1) {
                $conn->close();

                return response()->json(['error' => 'Estimate is locked'], 403);
            }

            if (!$isNew && $expectedUpdatedAt !== '' && $lockRow
                && estimate_normalize_updated_at($lockRow['updated_at']) !== estimate_normalize_updated_at($expectedUpdatedAt)) {
                $updatedAt = estimate_normalize_updated_at($lockRow['updated_at']);
                $conn->close();

                return response()->json([
                    'error' => 'This estimate was updated elsewhere. Reload to get the latest version.',
                    'conflict' => true,
                    'updated_at' => $updatedAt,
                ], 409);
            }
        }

        $existingData = null;
        $existingProjectType = '';

        if (!$isNew) {
            $existingStmt = $conn->prepare('SELECT data, project_type FROM estimates WHERE id = ? AND is_deleted = 0');

            if ($existingStmt) {
                $existingStmt->bind_param('s', $id);
                $existingStmt->execute();
                $existingResult = $existingStmt->get_result();
                $existingRow = $existingResult ? $existingResult->fetch_assoc() : null;
                $existingStmt->close();

                if ($existingRow) {
                    $decodedExisting = json_decode($existingRow['data'], true);
                    $existingData = is_array($decodedExisting) ? $decodedExisting : null;
                    $existingProjectType = trim((string) ($existingRow['project_type'] ?? ''));
                }
            }
        }

        if ($this->hidesRates()) {
            if (is_array($existingData)) {
                $data['discount'] = $existingData['discount'] ?? '0';
                $data['discountVisible'] = $existingData['discountVisible'] ?? false;
            }

            $data = estimate_rebuild_financial_fields($data, $existingData, $conn);
            $grandTotal = estimate_calculate_grand_total($data);
        }

        $data = estimate_preserve_admin_header_fields($data, $existingData, $existingProjectType);
        $projectType = trim((string) ($data['header']['projectType'] ?? $existingProjectType));
        $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);

        if ($jsonData === false) {
            $conn->close();

            return response()->json(['error' => 'Could not encode estimate data'], 400);
        }

        $quotationNumber = '';

        if ($isNew) {
            $insert = $conn->prepare(
                'INSERT INTO estimates (id, data, company_name, project_type, grand_total)
                 VALUES (?, ?, ?, ?, ?)'
            );

            if (!$insert) {
                $conn->close();

                return response()->json(['error' => 'Insert preparation failed'], 500);
            }

            $insert->bind_param('ssssd', $id, $jsonData, $companyName, $projectType, $grandTotal);
            $insert->execute();
            $insert->close();
            $quotationNumber = estimate_assign_quotation_number($conn, $id);
        } else {
            $stmt = $conn->prepare(
                'UPDATE estimates
                 SET data = ?, company_name = ?, project_type = ?, grand_total = ?
                 WHERE id = ? AND is_deleted = 0'
            );

            if (!$stmt) {
                $conn->close();

                return response()->json(['error' => 'Query preparation failed'], 500);
            }

            $stmt->bind_param('sssds', $jsonData, $companyName, $projectType, $grandTotal, $id);
            $stmt->execute();
            $stmt->close();
        }

        $lockResult = estimate_acquire_edit_lock($conn, $id, $editToken);

        if (!$lockResult['success']) {
            $conn->close();

            return response()->json(['error' => 'Saved but could not refresh edit lock'], 500);
        }

        $updatedStmt = $conn->prepare('SELECT updated_at FROM estimates WHERE id = ? AND is_deleted = 0');
        $updatedAt = '';

        if ($updatedStmt) {
            $updatedStmt->bind_param('s', $id);
            $updatedStmt->execute();
            $updatedResult = $updatedStmt->get_result();
            $updatedRow = $updatedResult ? $updatedResult->fetch_assoc() : null;
            $updatedStmt->close();

            if ($updatedRow) {
                $updatedAt = estimate_normalize_updated_at($updatedRow['updated_at']);
            }
        }

        $conn->close();

        return response()->json([
            'success' => true,
            'id' => $id,
            'edit_token' => $lockResult['edit_token'],
            'updated_at' => $updatedAt,
            'quotation_number' => $quotationNumber,
        ]);
    }

    public function show(Request $request)
    {
        $user = Auth::user();

        if (!$user->allows('estimates.list') && !$user->allows('estimates.create')) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        EstimateBridge::actingAs($user);

        $id = $this->estimateId($request->query('id', ''));

        if ($id === '') {
            return response()->json(['error' => 'Missing estimate id'], 400);
        }

        $conn = EstimateBridge::connection();

        if (!$conn) {
            return response()->json(['error' => 'Database connection failed'], 500);
        }

        estimate_ensure_table($conn);

        $stmt = $conn->prepare(
            'SELECT data, is_locked, updated_at, edit_token, edit_token_expires
             FROM estimates
             WHERE id = ? AND is_deleted = 0'
        );

        if (!$stmt) {
            $conn->close();

            return response()->json(['error' => 'Query preparation failed'], 500);
        }

        $stmt->bind_param('s', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            $conn->close();

            return response()->json(['error' => 'Estimate not found'], 404);
        }

        $decoded = json_decode($row['data'], true);
        $data = is_array($decoded) ? $decoded : [];
        $isLocked = (int) $row['is_locked'] === 1;

        if ($this->hidesRates()) {
            $data = estimate_strip_financial_fields($data);
        } elseif (!empty($data)) {
            $data = estimate_rebuild_financial_fields($data, $data, $conn, $isLocked);
        }

        if (!empty($data)) {
            $data = estimate_enrich_b2v_rates($data, $conn);
        }

        $payload = [
            'success' => true,
            'id' => $id,
            'data' => $data,
            'is_locked' => $isLocked,
            'updated_at' => estimate_normalize_updated_at($row['updated_at']),
            'is_being_edited' => estimate_is_edit_lock_active($row['edit_token'] ?? null, $row['edit_token_expires'] ?? null),
        ];

        $conn->close();

        return response()->json($payload);
    }

    public function acquire(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());

        $payload = $this->jsonPayload($request);
        $id = $this->estimateId($payload['id'] ?? '');
        $token = isset($payload['edit_token']) ? (string) $payload['edit_token'] : '';

        if ($id === '') {
            return response()->json(['error' => 'Missing estimate id'], 400);
        }

        $conn = EstimateBridge::connection();

        if (!$conn) {
            return response()->json(['error' => 'Database connection failed'], 500);
        }

        estimate_ensure_table($conn);

        $lockStmt = $conn->prepare('SELECT is_locked FROM estimates WHERE id = ? AND is_deleted = 0');

        if ($lockStmt) {
            $lockStmt->bind_param('s', $id);
            $lockStmt->execute();
            $lockResult = $lockStmt->get_result();
            $lockRow = $lockResult ? $lockResult->fetch_assoc() : null;
            $lockStmt->close();

            if (!$lockRow) {
                $conn->close();

                return response()->json(['error' => 'Estimate not found'], 404);
            }

            if ((int) $lockRow['is_locked'] === 1) {
                $conn->close();

                return response()->json(['error' => 'Estimate is locked'], 403);
            }
        }

        $result = estimate_acquire_edit_lock($conn, $id, $token);
        $conn->close();

        if (!$result['success']) {
            return response()->json($result, 423);
        }

        return response()->json($result);
    }

    public function release(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());

        $payload = $this->jsonPayload($request);
        $id = $this->estimateId($payload['id'] ?? '');
        $token = isset($payload['edit_token']) ? (string) $payload['edit_token'] : '';

        if ($id === '' || $token === '') {
            return response()->json(['error' => 'Missing estimate id or edit token'], 400);
        }

        $conn = EstimateBridge::connection();

        if (!$conn) {
            return response()->json(['error' => 'Database connection failed'], 500);
        }

        estimate_release_edit_lock($conn, $id, $token);
        $conn->close();

        return response()->json(['success' => true]);
    }

    public function searchItems(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());

        $query = trim((string) $request->query('q', ''));

        if ($query === '') {
            return response()->json([]);
        }

        $conn = EstimateBridge::connection();

        if (!$conn) {
            return response()->json(['error' => 'Database connection failed'], 500);
        }

        estimate_ensure_item_table($conn);

        $like = '%'.$query.'%';
        $rateMode = strtolower(trim((string) $request->query('mode', '')));
        $stmt = $conn->prepare(
            'SELECT i.id, i.item_name, i.unit, i.b2b_rate, i.d2c_rate, i.b2v_rate,
                    i.category_id, c.name AS category_name
             FROM estimate_item i
             LEFT JOIN estimate_category c ON c.id = i.category_id
             WHERE i.item_name LIKE ? AND i.is_hidden = 0
             ORDER BY i.item_name ASC
             LIMIT 15'
        );

        if (!$stmt) {
            $conn->close();

            return response()->json(['error' => 'Query preparation failed'], 500);
        }

        $stmt->bind_param('s', $like);
        $stmt->execute();
        $result = $stmt->get_result();
        $items = [];

        while ($row = $result->fetch_assoc()) {
            $item = [
                'id' => (int) $row['id'],
                'item_name' => $row['item_name'],
                'unit' => $row['unit'],
                'b2v_rate' => (string) ($row['b2v_rate'] ?? ''),
                'category_id' => $row['category_id'] !== null ? (int) $row['category_id'] : null,
                'category_name' => (string) ($row['category_name'] ?? ''),
            ];

            if ($rateMode === 'b2v') {
                // b2v_rate already included above
            } elseif (!$this->hidesRates()) {
                $item['b2b_rate'] = $row['b2b_rate'];
                $item['d2c_rate'] = $row['d2c_rate'];
            }

            $items[] = $item;
        }

        $stmt->close();
        $conn->close();

        return response()->json($items);
    }

    public function updatePhone(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());

        if (!Auth::user()->allows('estimates.fields')) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $payload = $this->jsonPayload($request);
        $id = $this->estimateId($payload['id'] ?? '');
        $phone = isset($payload['phone']) ? trim((string) $payload['phone']) : '';

        if ($id === '') {
            return response()->json(['error' => 'Invalid estimate id'], 400);
        }

        if (strlen($phone) > 32) {
            return response()->json(['error' => 'Phone number is too long'], 400);
        }

        $conn = EstimateBridge::connection();

        if (!$conn) {
            return response()->json(['error' => 'Database connection failed'], 500);
        }

        estimate_ensure_table($conn);

        $stmt = $conn->prepare('UPDATE estimates SET list_phone = ? WHERE id = ? AND is_deleted = 0');

        if (!$stmt) {
            $conn->close();

            return response()->json(['error' => 'Query preparation failed'], 500);
        }

        $stmt->bind_param('ss', $phone, $id);
        $stmt->execute();
        $updated = $stmt->affected_rows > 0;
        $stmt->close();
        $updatedAt = $this->currentUpdatedAt($conn, $id);
        $conn->close();

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'updated_at' => $updatedAt,
            'phone' => $phone,
        ]);
    }

    public function updateFields(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());

        if (!Auth::user()->allows('estimates.fields')) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $payload = $this->jsonPayload($request);
        $id = $this->estimateId($payload['id'] ?? '');
        $field = isset($payload['field']) ? trim((string) $payload['field']) : '';
        $value = isset($payload['value']) ? trim((string) $payload['value']) : '';

        if ($id === '') {
            return response()->json(['error' => 'Invalid estimate id'], 400);
        }

        $allowedFields = ['project_type', 'project_owner'];

        if (!in_array($field, $allowedFields, true)) {
            return response()->json(['error' => 'Invalid field'], 400);
        }

        if (strlen($value) > 255) {
            return response()->json(['error' => 'Value is too long'], 400);
        }

        $conn = EstimateBridge::connection();

        if (!$conn) {
            return response()->json(['error' => 'Database connection failed'], 500);
        }

        estimate_ensure_table($conn);

        $select = $conn->prepare('SELECT data, project_type FROM estimates WHERE id = ? AND is_deleted = 0');

        if (!$select) {
            $conn->close();

            return response()->json(['error' => 'Query preparation failed'], 500);
        }

        $select->bind_param('s', $id);
        $select->execute();
        $result = $select->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $select->close();

        if (!$row) {
            $conn->close();

            return response()->json(['error' => 'Estimate not found'], 404);
        }

        $data = json_decode((string) $row['data'], true);

        if (!is_array($data)) {
            $data = [];
        }

        if (!isset($data['header']) || !is_array($data['header'])) {
            $data['header'] = [];
        }

        $projectType = trim((string) ($row['project_type'] ?? ''));

        if ($field === 'project_type') {
            $projectType = $value;
            $data['header']['projectType'] = $value;
        } else {
            $data['header']['projectOwner'] = $value;
        }

        $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);

        if ($jsonData === false) {
            $conn->close();

            return response()->json(['error' => 'Could not encode estimate data'], 400);
        }

        $stmt = $conn->prepare('UPDATE estimates SET data = ?, project_type = ? WHERE id = ? AND is_deleted = 0');

        if (!$stmt) {
            $conn->close();

            return response()->json(['error' => 'Query preparation failed'], 500);
        }

        $stmt->bind_param('sss', $jsonData, $projectType, $id);
        $stmt->execute();
        $updated = $stmt->affected_rows > 0;
        $stmt->close();
        $updatedAt = $this->currentUpdatedAt($conn, $id);
        $conn->close();

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'updated_at' => $updatedAt,
            'field' => $field,
            'value' => $value,
        ]);
    }

    public function updateStatus(Request $request)
    {
        EstimateBridge::actingAs(Auth::user());

        if (!Auth::user()->allows('estimates.status')) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $payload = $this->jsonPayload($request);
        $id = $this->estimateId($payload['id'] ?? '');
        $status = isset($payload['status']) ? estimate_workflow_status_normalize($payload['status']) : '';

        if ($id === '') {
            return response()->json(['error' => 'Invalid estimate id'], 400);
        }

        $conn = EstimateBridge::connection();

        if (!$conn) {
            return response()->json(['error' => 'Database connection failed'], 500);
        }

        estimate_ensure_table($conn);

        $stmt = $conn->prepare('UPDATE estimates SET workflow_status = ? WHERE id = ? AND is_deleted = 0');

        if (!$stmt) {
            $conn->close();

            return response()->json(['error' => 'Query preparation failed'], 500);
        }

        $stmt->bind_param('ss', $status, $id);
        $stmt->execute();
        $updated = $stmt->affected_rows > 0;
        $stmt->close();
        $updatedAt = $this->currentUpdatedAt($conn, $id);
        $conn->close();

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'updated_at' => $updatedAt,
            'status' => $status,
            'label' => estimate_workflow_status_label($status),
        ]);
    }

    private function currentUpdatedAt($conn, string $id): string
    {
        $stmt = $conn->prepare('SELECT updated_at FROM estimates WHERE id = ? AND is_deleted = 0');

        if (!$stmt) {
            return '';
        }

        $stmt->bind_param('s', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        return $row ? estimate_normalize_updated_at($row['updated_at']) : '';
    }

    private function hidesRates(): bool
    {
        $user = Auth::user();

        return !$user || !$user->allows('estimates.rates');
    }

    private function estimateId($value): string
    {
        return preg_replace('/[^a-f0-9]/', '', strtolower((string) $value));
    }

    private function jsonPayload(Request $request): array
    {
        $payload = $request->json()->all();

        if (!is_array($payload) || $payload === []) {
            $payload = $request->all();
        }

        return is_array($payload) ? $payload : [];
    }
}
