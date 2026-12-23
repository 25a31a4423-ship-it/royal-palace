<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

start_secure_session();
$data = read_json_input();

$customerName = trim((string) ($data['customer_name'] ?? ''));
$service = trim((string) ($data['service'] ?? ''));
$rawMobile = isset($data['mobile_number']) ? (string) $data['mobile_number'] : null;

if ($customerName === '') {
    json_response(['ok' => false, 'error' => 'Please enter your name.'], 422);
}

if (mb_strlen($customerName) < 2 || mb_strlen($customerName) > 80) {
    json_response(['ok' => false, 'error' => 'Name must be between 2 and 80 characters.'], 422);
}

if ($service === '') {
    json_response(['ok' => false, 'error' => 'Please select a service.'], 422);
}

$mobile = normalize_mobile($rawMobile);
if ($mobile === '') {
    json_response(['ok' => false, 'error' => 'Please enter a valid mobile number with country code (e.g. +919876543210).'], 422);
}

try {
    $pdo = get_db();

    if (!is_valid_service($pdo, $service)) {
        json_response(['ok' => false, 'error' => 'Selected service is not valid.'], 422);
    }

    $pdo->beginTransaction();

    $tokenNumber = generate_next_token_number($pdo);
    $now = new DateTimeImmutable('now');
    $queueDate = $now->format('Y-m-d');
    $timing = $now->format('h:i A');
    $createdAt = $now->format('Y-m-d H:i:s');

    // Check if there is currently any Serving token; if none exist, promote this token directly
    $servingExists = (bool) $pdo->query("SELECT 1 FROM queue_tokens WHERE status = 'Serving' LIMIT 1")->fetchColumn();
    $initialStatus = $servingExists ? 'Waiting' : 'Serving';
    $servedAt = $servingExists ? null : $createdAt;

    $stmt = $pdo->prepare(
        'INSERT INTO queue_tokens
            (token_number, customer_name, mobile_number, service, queue_date, timing, status, created_at, served_at)
         VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $tokenNumber,
        $customerName,
        $mobile,
        $service,
        $queueDate,
        $timing,
        $initialStatus,
        $createdAt,
        $servedAt,
    ]);

    $newId = (int) $pdo->lastInsertId();
    $pdo->commit();

    $_SESSION['last_generated_token'] = [
        'id' => $newId,
        'token_number' => $tokenNumber,
        'customer_name' => $customerName,
        'service' => $service,
        'timing' => $timing,
        'mobile_number' => $mobile,
        'status' => $initialStatus,
    ];

    $waitingCount = (int) $pdo->query("SELECT COUNT(*) FROM queue_tokens WHERE status = 'Waiting'")->fetchColumn();

    json_response([
        'ok' => true,
        'token' => [
            'id' => $newId,
            'token_number' => $tokenNumber,
            'customer_name' => $customerName,
            'mobile_number' => $mobile,
            'service' => $service,
            'timing' => $timing,
            'status' => $initialStatus,
        ],
        'waiting_count' => $waitingCount,
        'redirect' => 'admin.php',
        'message' => "Token {$tokenNumber} generated successfully!",
    ], 201);
} catch (Throwable $ex) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('create_token error: ' . $ex->getMessage());
    json_response(['ok' => false, 'error' => 'Could not save your token right now. Please try again.'], 500);
}
