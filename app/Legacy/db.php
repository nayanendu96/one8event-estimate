<?php

date_default_timezone_set('Asia/Kolkata');

function estimate_env_value(string $key, string $default = ''): string
{
    if (array_key_exists($key, $_ENV) && $_ENV[$key] !== null && $_ENV[$key] !== false) {
        return (string) $_ENV[$key];
    }

    if (array_key_exists($key, $_SERVER) && $_SERVER[$key] !== null && $_SERVER[$key] !== false) {
        return (string) $_SERVER[$key];
    }

    $value = getenv($key);

    if ($value === false) {
        return $default;
    }

    return (string) $value;
}

function estimate_db_setting(string $key, string $default = ''): string
{
    $map = [
        'DB_HOST' => 'database.connections.mysql.host',
        'DB_DATABASE' => 'database.connections.mysql.database',
        'DB_USERNAME' => 'database.connections.mysql.username',
        'DB_PASSWORD' => 'database.connections.mysql.password',
    ];

    if (isset($map[$key]) && function_exists('config')) {
        try {
            $value = config($map[$key]);
        } catch (Throwable $e) {
            $value = null;
        }

        if (is_string($value) || is_numeric($value)) {
            return (string) $value;
        }
    }

    return estimate_env_value($key, $default);
}

global $db_host, $db_name, $db_user, $db_pass;

$db_host = estimate_db_setting('DB_HOST', '127.0.0.1');
$db_name = estimate_db_setting('DB_DATABASE', 'one8_estimates');
$db_user = estimate_db_setting('DB_USERNAME', 'root');
$db_pass = estimate_db_setting('DB_PASSWORD', '');

function estimate_db_connect()
{
    global $db_host, $db_name, $db_user, $db_pass;

    $db_host = estimate_db_setting('DB_HOST', '127.0.0.1');
    $db_name = estimate_db_setting('DB_DATABASE', 'one8_estimates');
    $db_user = estimate_db_setting('DB_USERNAME', 'root');
    $db_pass = estimate_db_setting('DB_PASSWORD', '');

    mysqli_report(MYSQLI_REPORT_OFF);

    $conn = mysqli_init();
    if (!$conn) {
        return null;
    }

    $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);

    $ok = @$conn->real_connect($db_host, $db_user, $db_pass, $db_name);

    if (!$ok || $conn->connect_error) {
        return null;
    }

    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+05:30'");

    return $conn;
}

function estimate_format_datetime($value, $format = 'd M Y, h:i A')
{
    if (!$value) {
        return '';
    }

    try {
        $date = new DateTimeImmutable((string) $value, new DateTimeZone('Asia/Kolkata'));
    } catch (Exception $e) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    return htmlspecialchars($date->format($format), ENT_QUOTES, 'UTF-8');
}

function estimate_normalize_updated_at($value): string
{
    $value = trim((string) $value);

    if ($value === '') {
        return '';
    }

    try {
        $date = new DateTimeImmutable($value, new DateTimeZone('Asia/Kolkata'));
    } catch (Exception $e) {
        return $value;
    }

    return $date->format('Y-m-d H:i:s');
}

function estimate_app_base_path()
{
    static $base = null;

    if ($base !== null) {
        return $base;
    }

    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $appRoot = realpath(dirname(__DIR__));

    if ($documentRoot && $appRoot) {
        $documentRoot = str_replace('\\', '/', $documentRoot);
        $appRoot = str_replace('\\', '/', $appRoot);

        if (strpos($appRoot, $documentRoot) === 0) {
            $base = substr($appRoot, strlen($documentRoot));
            $base = rtrim($base, '/');

            return $base;
        }
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $scriptDir = rtrim(dirname($scriptName), '/');

    if (substr($scriptDir, -4) === '/api') {
        $base = rtrim(dirname($scriptDir), '/');
    } else {
        $base = $scriptDir;
    }

    if ($base === '/' || $base === '.') {
        $base = '';
    }

    return $base;
}

function estimate_app_url($path)
{
    $path = ltrim(trim((string) $path), '/');

    if ($path === '' || strpos($path, '://') !== false || strpos($path, '..') !== false) {
        $path = 'estimates.php';
    }

    $base = estimate_app_base_path();

    if ($base === '') {
        return '/' . $path;
    }

    return $base . '/' . $path;
}

function estimate_share_url($id)
{
    $path = estimate_app_url('index.php?id=' . rawurlencode((string) $id) . '&view=1');
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host . $path;
}

function estimate_edit_lock_minutes(): int
{
    return 3;
}

function estimate_ensure_edit_lock_columns($conn): bool
{
    $tokenCheck = $conn->query("SHOW COLUMNS FROM estimates LIKE 'edit_token'");

    if ($tokenCheck && $tokenCheck->num_rows === 0) {
        $conn->query(
            'ALTER TABLE estimates
             ADD COLUMN edit_token VARCHAR(64) DEFAULT NULL AFTER is_deleted,
             ADD COLUMN edit_token_expires DATETIME DEFAULT NULL AFTER edit_token'
        );
    }

    return true;
}

function estimate_normalize_edit_token(string $token): string
{
    return preg_replace('/[^a-f0-9]/', '', strtolower($token));
}

function estimate_is_edit_lock_active(?string $token, ?string $expiresAt): bool
{
    if ($token === null || $token === '' || $expiresAt === null || $expiresAt === '') {
        return false;
    }

    try {
        $expires = new DateTimeImmutable((string) $expiresAt, new DateTimeZone('Asia/Kolkata'));
    } catch (Exception $e) {
        return false;
    }

    return $expires > new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
}

function estimate_fetch_edit_lock($conn, string $id): ?array
{
    $stmt = $conn->prepare(
        'SELECT edit_token, edit_token_expires
         FROM estimates
         WHERE id = ? AND is_deleted = 0'
    );

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $row ?: null;
}

function estimate_verify_edit_token($conn, string $id, string $token): bool
{
    $token = estimate_normalize_edit_token($token);

    if ($token === '') {
        return false;
    }

    $row = estimate_fetch_edit_lock($conn, $id);

    if (!$row) {
        return false;
    }

    return estimate_normalize_edit_token((string) ($row['edit_token'] ?? '')) === $token
        && estimate_is_edit_lock_active($row['edit_token'] ?? null, $row['edit_token_expires'] ?? null);
}

function estimate_acquire_edit_lock($conn, string $id, string $token = ''): array
{
    $token = estimate_normalize_edit_token($token);
    $row = estimate_fetch_edit_lock($conn, $id);

    if (!$row) {
        return ['success' => false, 'error' => 'Estimate not found'];
    }

    $currentToken = estimate_normalize_edit_token((string) ($row['edit_token'] ?? ''));
    $lockActive = estimate_is_edit_lock_active($row['edit_token'] ?? null, $row['edit_token_expires'] ?? null);

    if ($lockActive && $currentToken !== '' && $currentToken !== $token) {
        return ['success' => false, 'error' => 'Someone else is editing this quotation'];
    }

    $newToken = $token !== '' ? $token : bin2hex(random_bytes(16));
    $minutes = estimate_edit_lock_minutes();

    $stmt = $conn->prepare(
        'UPDATE estimates
         SET edit_token = ?, edit_token_expires = DATE_ADD(NOW(), INTERVAL ? MINUTE)
         WHERE id = ? AND is_deleted = 0'
    );

    if (!$stmt) {
        return ['success' => false, 'error' => 'Could not acquire edit lock'];
    }

    $stmt->bind_param('sis', $newToken, $minutes, $id);
    $stmt->execute();
    $updated = $stmt->affected_rows > 0;
    $stmt->close();

    if (!$updated) {
        return ['success' => false, 'error' => 'Could not acquire edit lock'];
    }

    return [
        'success' => true,
        'edit_token' => $newToken,
        'expires_in' => $minutes * 60,
    ];
}

function estimate_refresh_edit_lock($conn, string $id, string $token): bool
{
    if (!estimate_verify_edit_token($conn, $id, $token)) {
        return false;
    }

    $token = estimate_normalize_edit_token($token);
    $minutes = estimate_edit_lock_minutes();

    $stmt = $conn->prepare(
        'UPDATE estimates
         SET edit_token_expires = DATE_ADD(NOW(), INTERVAL ? MINUTE)
         WHERE id = ? AND edit_token = ? AND is_deleted = 0'
    );

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('iss', $minutes, $id, $token);
    $stmt->execute();
    $updated = $stmt->affected_rows > 0;
    $stmt->close();

    return $updated;
}

function estimate_release_edit_lock($conn, string $id, string $token): void
{
    $token = estimate_normalize_edit_token($token);

    if ($token === '') {
        return;
    }

    $stmt = $conn->prepare(
        'UPDATE estimates
         SET edit_token = NULL, edit_token_expires = NULL
         WHERE id = ? AND edit_token = ? AND is_deleted = 0'
    );

    if (!$stmt) {
        return;
    }

    $stmt->bind_param('ss', $id, $token);
    $stmt->execute();
    $stmt->close();
}

function estimate_has_items(array $data)
{
    if (empty($data['groups']) || !is_array($data['groups'])) {
        return false;
    }

    foreach ($data['groups'] as $group) {
        if (empty($group['items']) || !is_array($group['items'])) {
            continue;
        }

        foreach ($group['items'] as $item) {
            foreach (['name', 'description', 'size', 'qty', 'unit', 'rate', 'day'] as $field) {
                if (trim((string) ($item[$field] ?? '')) !== '') {
                    return true;
                }
            }
        }
    }

    return false;
}

function estimate_ensure_table($conn)
{
    $sql = 'CREATE TABLE IF NOT EXISTS estimates (
        id VARCHAR(32) NOT NULL PRIMARY KEY,
        data JSON NOT NULL,
        company_name VARCHAR(255) DEFAULT NULL,
        project_type VARCHAR(255) DEFAULT NULL,
        grand_total DECIMAL(15,2) DEFAULT 0,
        is_locked TINYINT(1) NOT NULL DEFAULT 0,
        is_deleted TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_updated (updated_at DESC)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

    if (!$conn->query($sql)) {
        return false;
    }

    $columnCheck = $conn->query("SHOW COLUMNS FROM estimates LIKE 'is_locked'");

    if ($columnCheck && $columnCheck->num_rows === 0) {
        $conn->query('ALTER TABLE estimates ADD COLUMN is_locked TINYINT(1) NOT NULL DEFAULT 0 AFTER grand_total');
    }

    $deletedCheck = $conn->query("SHOW COLUMNS FROM estimates LIKE 'is_deleted'");

    if ($deletedCheck && $deletedCheck->num_rows === 0) {
        $conn->query('ALTER TABLE estimates ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER is_locked');
    }

    estimate_ensure_edit_lock_columns($conn);

    $listPhoneCheck = $conn->query("SHOW COLUMNS FROM estimates LIKE 'list_phone'");

    if ($listPhoneCheck && $listPhoneCheck->num_rows === 0) {
        $conn->query('ALTER TABLE estimates ADD COLUMN list_phone VARCHAR(32) DEFAULT NULL AFTER project_type');
    }

    $workflowStatusCheck = $conn->query("SHOW COLUMNS FROM estimates LIKE 'workflow_status'");

    if ($workflowStatusCheck && $workflowStatusCheck->num_rows === 0) {
        $conn->query("ALTER TABLE estimates ADD COLUMN workflow_status VARCHAR(16) NOT NULL DEFAULT 'open' AFTER list_phone");
    }

    $createdAtCheck = $conn->query("SHOW COLUMNS FROM estimates LIKE 'created_at'");

    if ($createdAtCheck && $createdAtCheck->num_rows === 0) {
        $conn->query('ALTER TABLE estimates ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER is_deleted');
    }

    $updatedAtCheck = $conn->query("SHOW COLUMNS FROM estimates LIKE 'updated_at'");

    if ($updatedAtCheck && $updatedAtCheck->num_rows === 0) {
        $conn->query('ALTER TABLE estimates ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at');
    }

    estimate_ensure_quotation_numbers($conn);

    return true;
}

function estimate_financial_year_label($value = null): string
{
    try {
        if ($value instanceof DateTimeInterface) {
            $date = DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('Asia/Kolkata'));
        } elseif ($value === null || $value === '') {
            $date = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
        } else {
            $date = new DateTimeImmutable((string) $value, new DateTimeZone('Asia/Kolkata'));
        }
    } catch (Exception $e) {
        $date = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
    }

    $year = (int) $date->format('Y');
    $month = (int) $date->format('n');
    $start = $month >= 4 ? $year : $year - 1;

    return sprintf('%02d-%02d', $start % 100, ($start + 1) % 100);
}

function estimate_format_quotation_number(string $financialYear, int $seq): string
{
    return 'O8Q/'.$financialYear.'/'.(10000 + $seq);
}

function estimate_ensure_quotation_numbers($conn): void
{
    $columns = [
        'financial_year' => 'ALTER TABLE estimates ADD COLUMN financial_year CHAR(5) DEFAULT NULL AFTER id',
        'quotation_seq' => 'ALTER TABLE estimates ADD COLUMN quotation_seq INT UNSIGNED DEFAULT NULL AFTER financial_year',
        'quotation_number' => 'ALTER TABLE estimates ADD COLUMN quotation_number VARCHAR(32) DEFAULT NULL AFTER quotation_seq',
    ];

    foreach ($columns as $name => $sql) {
        $check = $conn->query("SHOW COLUMNS FROM estimates LIKE '".$name."'");

        if ($check && $check->num_rows === 0) {
            $conn->query($sql);
        }
    }

    $conn->query(
        'CREATE TABLE IF NOT EXISTS quotation_counters (
            financial_year CHAR(5) NOT NULL PRIMARY KEY,
            last_seq INT UNSIGNED NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $index = $conn->query("SHOW INDEX FROM estimates WHERE Key_name = 'estimates_quotation_number_unique'");

    if ($index && $index->num_rows === 0) {
        $conn->query('ALTER TABLE estimates ADD UNIQUE KEY estimates_quotation_number_unique (quotation_number)');
    }

    estimate_backfill_quotation_numbers($conn);
}

function estimate_next_quotation_seq($conn, string $financialYear): int
{
    $stmt = $conn->prepare(
        'INSERT INTO quotation_counters (financial_year, last_seq)
         VALUES (?, LAST_INSERT_ID(1))
         ON DUPLICATE KEY UPDATE last_seq = LAST_INSERT_ID(last_seq + 1)'
    );

    if (!$stmt) {
        return 0;
    }

    $stmt->bind_param('s', $financialYear);
    $ok = $stmt->execute();
    $stmt->close();

    if (!$ok) {
        return 0;
    }

    $result = $conn->query('SELECT LAST_INSERT_ID() AS seq');
    $row = $result ? $result->fetch_assoc() : null;

    return (int) ($row['seq'] ?? 0);
}

function estimate_assign_quotation_number($conn, string $id, $createdAt = null): string
{
    $existingStmt = $conn->prepare('SELECT created_at, quotation_number FROM estimates WHERE id = ?');

    if (!$existingStmt) {
        return '';
    }

    $existingStmt->bind_param('s', $id);
    $existingStmt->execute();
    $existingResult = $existingStmt->get_result();
    $existing = $existingResult ? $existingResult->fetch_assoc() : null;
    $existingStmt->close();

    if (!$existing) {
        return '';
    }

    $current = trim((string) ($existing['quotation_number'] ?? ''));

    if ($current !== '') {
        return $current;
    }

    if ($createdAt === null || $createdAt === '') {
        $createdAt = $existing['created_at'] ?? null;
    }

    $financialYear = estimate_financial_year_label($createdAt);
    $seq = estimate_next_quotation_seq($conn, $financialYear);

    if ($seq < 1) {
        return '';
    }

    $number = estimate_format_quotation_number($financialYear, $seq);
    $stmt = $conn->prepare(
        'UPDATE estimates
         SET financial_year = ?, quotation_seq = ?, quotation_number = ?
         WHERE id = ? AND (quotation_number IS NULL OR quotation_number = \'\')'
    );

    if (!$stmt) {
        return '';
    }

    $stmt->bind_param('siss', $financialYear, $seq, $number, $id);
    $stmt->execute();
    $updated = $stmt->affected_rows > 0;
    $stmt->close();

    if ($updated) {
        return $number;
    }

    $again = $conn->prepare('SELECT quotation_number FROM estimates WHERE id = ?');

    if (!$again) {
        return '';
    }

    $again->bind_param('s', $id);
    $again->execute();
    $againResult = $again->get_result();
    $againRow = $againResult ? $againResult->fetch_assoc() : null;
    $again->close();

    return trim((string) ($againRow['quotation_number'] ?? ''));
}

function estimate_backfill_quotation_numbers($conn): void
{
    $pending = $conn->query(
        "SELECT COUNT(*) AS n FROM estimates WHERE quotation_number IS NULL OR quotation_number = ''"
    );
    $countRow = $pending ? $pending->fetch_assoc() : null;

    if (!$countRow || (int) $countRow['n'] === 0) {
        return;
    }

    $conn->begin_transaction();

    $result = $conn->query(
        "SELECT id FROM estimates
         WHERE quotation_number IS NULL OR quotation_number = ''
         ORDER BY created_at ASC, id ASC
         FOR UPDATE"
    );

    if (!$result) {
        $conn->rollback();

        return;
    }

    $ids = [];

    while ($row = $result->fetch_assoc()) {
        $ids[] = (string) $row['id'];
    }

    foreach ($ids as $id) {
        if (estimate_assign_quotation_number($conn, $id) === '') {
            $conn->rollback();

            return;
        }
    }

    $conn->commit();
}

function estimate_workflow_status_normalize($value): string
{
    $value = strtolower(trim((string) $value));

    if (in_array($value, ['open', 'accepted', 'rejected'], true)) {
        return $value;
    }

    return 'open';
}

function estimate_workflow_status_label(string $status): string
{
    $labels = [
        'open' => 'Open',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
    ];

    return $labels[$status] ?? 'Open';
}

function estimate_company_brand_html(): string
{
    return '<div class="companyBrand">'
        . '<div class="companyBrandTitle"><span class="">WOAN</span> <span class="">EIGHT</span> EVENT PRIVATE LIMITED</div>'
        . '<div class="companyBrandAddress">'
        . '<div>GE-171, Rajdanga Main Road, Sector G, East Kolkata Twp, Kolkata, West Bengal 700107</div>'
        . '<div>Landline: +91 3365982843 &nbsp; Phone: +91 9800821100</div>'
        . '</div>'
        . '</div>';
}

function estimate_preserve_admin_header_fields(array $incoming, $existing, string $existingProjectType = ''): array
{
    if (!isset($incoming['header']) || !is_array($incoming['header'])) {
        $incoming['header'] = [];
    }

    $existingHeader = (is_array($existing) && is_array($existing['header'] ?? null))
        ? $existing['header']
        : [];

    $incoming['header']['projectType'] = trim((string) ($existingHeader['projectType'] ?? $existingProjectType));
    $incoming['header']['projectOwner'] = trim((string) ($existingHeader['projectOwner'] ?? ''));

    return $incoming;
}

function estimate_extract_project_owner($dataJson): string
{
    $data = json_decode((string) $dataJson, true);

    if (!is_array($data)) {
        return '';
    }

    return trim((string) ($data['header']['projectOwner'] ?? ''));
}

function estimate_extract_event_date($dataJson): string
{
    $data = json_decode((string) $dataJson, true);

    if (!is_array($data)) {
        return '';
    }

    return trim((string) ($data['header']['eventDate'] ?? ''));
}

function estimate_parse_event_date_ymd($value): string
{
    $value = trim((string) $value);

    if ($value === '') {
        return '';
    }

    $value = preg_replace('/(\d+)(st|nd|rd|th)\b/i', '$1', $value);
    $value = preg_replace('/\s+/', ' ', $value);

    $formats = [
        'Y-m-d',
        'Y/m/d',
        'd/m/Y',
        'j/n/Y',
        'd-m-Y',
        'j-n-Y',
        'd.m.Y',
        'j.n.Y',
        'd/m/y',
        'j/n/y',
        'd-m-y',
        'j-n-y',
        'd.m.y',
        'j.n.y',
        'd M Y',
        'j M Y',
        'd M y',
        'j M y',
        'd F Y',
        'j F Y',
        'd F y',
        'j F y',
        'M d Y',
        'M j Y',
        'F d Y',
        'F j Y',
        'M d, Y',
        'M j, Y',
        'F d, Y',
        'F j, Y',
    ];

    $timezone = new DateTimeZone('Asia/Kolkata');

    foreach ($formats as $format) {
        $date = DateTimeImmutable::createFromFormat('!' . $format, $value, $timezone);
        if (!$date instanceof DateTimeImmutable) {
            continue;
        }

        $errors = DateTimeImmutable::getLastErrors();
        if (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0)) {
            continue;
        }

        return $date->format('Y-m-d');
    }

    return '';
}

/**
 * First and last day of an event, as Y-m-d. A single date is one day.
 * A range such as "10-12 Dec 2026" or "10 Dec 2026 to 12 Dec 2026" covers each day.
 *
 * @return array{0: string, 1: string}
 */
function estimate_event_date_span($value): array
{
    $empty = ['', ''];
    $value = trim((string) $value);

    if ($value === '') {
        return $empty;
    }

    $value = preg_replace('/(\d+)(st|nd|rd|th)\b/i', '$1', $value);
    $value = str_replace(["\u{2013}", "\u{2014}", '~'], '-', (string) $value);
    $value = trim((string) preg_replace('/\s+/', ' ', $value));

    $single = estimate_parse_event_date_ymd($value);

    if ($single !== '') {
        return [$single, $single];
    }

    $parts = null;

    if (preg_match('/^(.+?)\s+(?:to|till|until|through)\s+(.+)$/i', $value, $match)) {
        $parts = [$match[1], $match[2]];
    } elseif (preg_match('/^(.+?)\s+-\s+(.+)$/', $value, $match)) {
        $parts = [$match[1], $match[2]];
    } elseif (preg_match('/^(\d{1,2})\s*-\s*(\d{1,2})\s+([A-Za-z]+)\s+(\d{2,4})$/', $value, $match)) {
        $parts = [$match[1].' '.$match[3].' '.$match[4], $match[2].' '.$match[3].' '.$match[4]];
    } elseif (preg_match('/^(\d{1,2})\s*-\s*(\d{1,2}\s+[A-Za-z]+\s+\d{2,4})$/', $value, $match)) {
        $parts = [$match[1], $match[2]];
    } elseif (preg_match('/^(\d{1,2}\s+[A-Za-z]+\s+\d{2,4})\s*-\s*(\d{1,2}\s+[A-Za-z]+\s+\d{2,4})$/', $value, $match)) {
        $parts = [$match[1], $match[2]];
    } elseif (preg_match('/^(\d{1,2}[\/.]\d{1,2}[\/.]\d{2,4})\s*-\s*(\d{1,2}[\/.]\d{1,2}[\/.]\d{2,4})$/', $value, $match)) {
        $parts = [$match[1], $match[2]];
    }

    if ($parts === null) {
        return $empty;
    }

    $start = estimate_event_date_part($parts[0], $parts[1]);
    $end = estimate_event_date_part($parts[1], $parts[0]);

    if ($start === '' || $end === '') {
        $only = $start !== '' ? $start : $end;

        return $only === '' ? $empty : [$only, $only];
    }

    if ($start > $end) {
        [$start, $end] = [$end, $start];
    }

    $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $start, new DateTimeZone('Asia/Kolkata'));
    $endDate = DateTimeImmutable::createFromFormat('!Y-m-d', $end, new DateTimeZone('Asia/Kolkata'));

    if (!$startDate instanceof DateTimeImmutable || !$endDate instanceof DateTimeImmutable) {
        return $empty;
    }

    if ($startDate->diff($endDate)->days > 92) {
        return [$start, $start];
    }

    return [$start, $end];
}

function estimate_event_date_part(string $part, string $other): string
{
    $part = trim($part);
    $parsed = estimate_parse_event_date_ymd($part);

    if ($parsed !== '') {
        return $parsed;
    }

    $otherParsed = estimate_parse_event_date_ymd(trim($other));
    $year = $otherParsed !== ''
        ? substr($otherParsed, 0, 4)
        : (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y');

    if (!preg_match('/\d{4}/', $part)) {
        $parsed = estimate_parse_event_date_ymd($part.' '.$year);

        if ($parsed !== '') {
            return $parsed;
        }
    }

    if (preg_match('/^\d{1,2}$/', $part)) {
        $anchor = $otherParsed !== '' ? $otherParsed : estimate_parse_event_date_ymd(trim($other).' '.$year);

        if ($anchor !== '') {
            $base = DateTimeImmutable::createFromFormat('!Y-m-d', $anchor, new DateTimeZone('Asia/Kolkata'));
            $day = (int) $part;

            if ($base instanceof DateTimeImmutable && $day >= 1 && $day <= (int) $base->format('t')) {
                return $base->setDate((int) $base->format('Y'), (int) $base->format('m'), $day)->format('Y-m-d');
            }
        }
    }

    return '';
}

function estimate_event_day_count($dataJson): int
{
    $data = json_decode((string) $dataJson, true);

    if (!is_array($data) || empty($data['dayColumnVisible'])) {
        return 1;
    }

    $max = 1;

    foreach ($data['groups'] ?? [] as $group) {
        if (!is_array($group)) {
            continue;
        }

        foreach ($group['items'] ?? [] as $item) {
            if (!is_array($item)) {
                continue;
            }

            $day = (int) round((float) ($item['day'] ?? 0));

            if ($day > $max && $day <= 31) {
                $max = $day;
            }
        }
    }

    return $max;
}

function estimate_sort_estimates_by_event_date(array $estimates): array
{
    usort($estimates, function (array $a, array $b): int {
        $aYmd = estimate_parse_event_date_ymd(estimate_extract_event_date($a['data'] ?? ''));
        $bYmd = estimate_parse_event_date_ymd(estimate_extract_event_date($b['data'] ?? ''));

        if ($aYmd === $bYmd) {
            $aUpdated = (string) ($a['updated_at'] ?? '');
            $bUpdated = (string) ($b['updated_at'] ?? '');

            return strcmp($bUpdated, $aUpdated);
        }

        if ($aYmd === '') {
            return 1;
        }

        if ($bYmd === '') {
            return -1;
        }

        return strcmp($bYmd, $aYmd);
    });

    return $estimates;
}

function estimate_format_event_date($value): string
{
    $ymd = estimate_parse_event_date_ymd($value);

    if ($ymd !== '') {
        return estimate_format_datetime($ymd, 'd M Y');
    }

    $value = trim((string) $value);

    return $value !== '' ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : '';
}

function estimate_ensure_item_table($conn)
{
    $hiddenCheck = $conn->query("SHOW COLUMNS FROM estimate_item LIKE 'is_hidden'");

    if ($hiddenCheck && $hiddenCheck->num_rows === 0) {
        $conn->query('ALTER TABLE estimate_item ADD COLUMN is_hidden TINYINT(1) NOT NULL DEFAULT 0 AFTER d2c_rate');
    }

    $b2vCheck = $conn->query("SHOW COLUMNS FROM estimate_item LIKE 'b2v_rate'");

    if ($b2vCheck && $b2vCheck->num_rows === 0) {
        $conn->query('ALTER TABLE estimate_item ADD COLUMN b2v_rate VARCHAR(64) DEFAULT NULL AFTER d2c_rate');
    }

    $itemCategoryCheck = $conn->query("SHOW COLUMNS FROM estimate_item LIKE 'category_id'");

    if ($itemCategoryCheck && $itemCategoryCheck->num_rows === 0) {
        $conn->query('ALTER TABLE estimate_item ADD COLUMN category_id INT UNSIGNED NULL DEFAULT NULL');
        $conn->query('ALTER TABLE estimate_item ADD INDEX estimate_item_category_id_index (category_id)');
    }

    $sortCheck = $conn->query("SHOW COLUMNS FROM estimate_category LIKE 'sort_order'");

    if ($sortCheck && $sortCheck->num_rows === 0) {
        $conn->query('ALTER TABLE estimate_category ADD COLUMN sort_order INT UNSIGNED NOT NULL DEFAULT 0');
        $conn->query('UPDATE estimate_category SET sort_order = id');
    }

    return true;
}

function estimate_soft_delete($conn, $id)
{
    $stmt = $conn->prepare(
        'UPDATE estimates
         SET is_deleted = 1
         WHERE id = ? AND is_locked = 0 AND is_deleted = 0'
    );

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('s', $id);
    $stmt->execute();
    $deleted = $stmt->affected_rows > 0;
    $stmt->close();

    return $deleted;
}
