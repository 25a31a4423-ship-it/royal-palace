<?php
declare(strict_types=1);

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

function get_active_services(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT id, name, code, description FROM services WHERE is_active = 1 ORDER BY sort_order ASC, name ASC'
    );
    return $stmt->fetchAll();
}

function is_valid_service(PDO $pdo, string $serviceName): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM services WHERE name = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$serviceName]);
    return (bool) $stmt->fetchColumn();
}

function normalize_mobile(?string $mobile): ?string
{
    $trimmed = trim((string) $mobile);
    if ($trimmed === '') {
        return null;
    }
    $digits = preg_replace('/\D+/', '', $trimmed);
    if ($digits === null || strlen($digits) < 8 || strlen($digits) > 15) {
        return '';
    }
    return '+' . $digits;
}

function mobile_digits_for_whatsapp(string $mobile): string
{
    return preg_replace('/\D+/', '', $mobile) ?? '';
}

function format_whatsapp_message(string $tokenNumber, string $timing): string
{
    return "Dear Customer,\n\n"
        . "Your token number is {$tokenNumber}.\n\n"
        . "Please wait. We will notify you when your turn arrives.\n\n"
        . "Thank you for choosing Royal Palace!\n\n"
        . "Time: {$timing}";
}

/**
 * Generates the next unique sequential A-series token number (A001, A002, A003...).
 * Must be called inside an active PDO transaction.
 */
function generate_next_token_number(PDO $pdo): string
{
    $stmt = $pdo->query(
        "SELECT MAX(CAST(SUBSTRING(token_number, 2) AS UNSIGNED)) AS max_num
         FROM queue_tokens
         WHERE token_number REGEXP '^A[0-9]+$'
         FOR UPDATE"
    );
    $maxNum = (int) ($stmt->fetchColumn() ?: 0);
    $nextNum = $maxNum + 1;
    return 'A' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
}

/**
 * Returns live queue summary, serving token, up next list, and overview rows.
 */
function get_queue_snapshot(PDO $pdo, ?string $statusFilter = null, ?string $search = null, int $limit = 100): array
{
    // Live counts from database
    $countsStmt = $pdo->query(
        "SELECT
            SUM(CASE WHEN status = 'Waiting' THEN 1 ELSE 0 END) AS waiting_count,
            SUM(CASE WHEN status = 'Serving' THEN 1 ELSE 0 END) AS serving_count,
            SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) AS completed_count,
            COUNT(*) AS total_count
         FROM queue_tokens"
    );
    $counts = $countsStmt->fetch() ?: [];

    // Current serving token
    $servingStmt = $pdo->query(
        "SELECT id, token_number, customer_name, mobile_number, service, timing, status, queue_date, created_at, served_at
         FROM queue_tokens
         WHERE status = 'Serving'
         ORDER BY served_at DESC, id ASC
         LIMIT 1"
    );
    $serving = $servingStmt->fetch() ?: null;

    // Up next tokens: current serving + next 4 waiting tokens (matching Display Board)
    $upNextStmt = $pdo->query(
        "SELECT id, token_number, customer_name, mobile_number, service, timing, status
         FROM queue_tokens
         WHERE status IN ('Serving', 'Waiting')
         ORDER BY CASE status WHEN 'Serving' THEN 0 ELSE 1 END, id ASC
         LIMIT 5"
    );
    $upNext = $upNextStmt->fetchAll();

    // Filtered queue overview list (default puts Serving first, then Waiting ascending, then Completed newest first)
    $where = [];
    $params = [];

    $validFilters = ['Serving', 'Waiting', 'Completed', 'Active'];
    if ($statusFilter && in_array($statusFilter, $validFilters, true)) {
        if ($statusFilter === 'Active') {
            $where[] = "status IN ('Serving', 'Waiting')";
        } else {
            $where[] = 'status = ?';
            $params[] = $statusFilter;
        }
    }

    if ($search !== null && trim($search) !== '') {
        $q = '%' . trim($search) . '%';
        $where[] = '(token_number LIKE ? OR customer_name LIKE ? OR service LIKE ? OR COALESCE(mobile_number, "") LIKE ?)';
        array_push($params, $q, $q, $q, $q);
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $safeLimit = max(1, min(300, $limit));

    $listSql = "SELECT id, token_number, customer_name, mobile_number, service, timing, status, queue_date, created_at
                FROM queue_tokens
                {$whereSql}
                ORDER BY
                    CASE status
                        WHEN 'Serving' THEN 0
                        WHEN 'Waiting' THEN 1
                        WHEN 'Completed' THEN 2
                        ELSE 3
                    END,
                    CASE WHEN status IN ('Serving', 'Waiting') THEN id ELSE -id END ASC
                LIMIT {$safeLimit}";

    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($params);
    $rows = $listStmt->fetchAll();

    return [
        'serving' => $serving,
        'counts' => [
            'waiting' => (int) ($counts['waiting_count'] ?? 0),
            'serving' => (int) ($counts['serving_count'] ?? 0),
            'completed' => (int) ($counts['completed_count'] ?? 0),
            'total' => (int) ($counts['total_count'] ?? 0),
        ],
        'up_next' => $upNext,
        'queue' => $rows,
        'server_time' => date('h:i:s A'),
        'server_date' => date('l, d M Y'),
    ];
}
