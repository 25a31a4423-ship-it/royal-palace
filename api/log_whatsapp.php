<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$admin = require_admin_api();
$data = read_json_input();
$csrf = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verify_csrf_token(is_string($csrf) ? $csrf : null)) {
    json_response(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.'], 403);
}

$customerName = trim((string) ($data['customer_name'] ?? ''));
$rawMobile = trim((string) ($data['mobile_number'] ?? ''));
$tokenNumber = trim((string) ($data['token_number'] ?? ''));
$timing = trim((string) ($data['timing'] ?? date('h:i A')));

if ($customerName === '') {
    json_response(['ok' => false, 'error' => 'Please enter customer name.'], 422);
}

$mobile = normalize_mobile($rawMobile);
if ($mobile === null || $mobile === '') {
    json_response([
        'ok' => false,
        'error' => 'Please enter a valid mobile number with country code (e.g. +919876543210).',
    ], 422);
}

if ($tokenNumber === '') {
    json_response(['ok' => false, 'error' => 'Token number is required.'], 422);
}

$messageBody = format_whatsapp_message($tokenNumber, $timing);
$waDigits = mobile_digits_for_whatsapp($mobile);
$waUrl = 'https://wa.me/' . $waDigits . '?text=' . rawurlencode($messageBody);

try {
    $pdo = get_db();

    $tokenStmt = $pdo->prepare('SELECT id FROM queue_tokens WHERE token_number = ? LIMIT 1');
    $tokenStmt->execute([$tokenNumber]);
    $tokenId = $tokenStmt->fetchColumn();
    $tokenId = $tokenId !== false ? (int) $tokenId : null;

    if ($tokenId !== null) {
        $pdo->prepare('UPDATE queue_tokens SET mobile_number = ?, customer_name = ? WHERE id = ?')
            ->execute([$mobile, $customerName, $tokenId]);
    }

    $logStmt = $pdo->prepare(
        'INSERT INTO whatsapp_logs
            (token_id, token_number, customer_name, mobile_number, message_body, delivery_method, delivery_status, sent_by)
         VALUES
            (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $logStmt->execute([
        $tokenId,
        $tokenNumber,
        $customerName,
        $mobile,
        $messageBody,
        'click_to_chat',
        'Prepared (Click-to-Chat)',
        $admin['username'],
    ]);

    json_response([
        'ok' => true,
        'whatsapp_url' => $waUrl,
        'mobile_number' => $mobile,
        'message_body' => $messageBody,
        'message' => 'Opening WhatsApp with pre-filled alert message!',
    ]);
} catch (Throwable $ex) {
    error_log('log_whatsapp error: ' . $ex->getMessage());
    json_response(['ok' => false, 'error' => 'Could not log WhatsApp notification.'], 500);
}
