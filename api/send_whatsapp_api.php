<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/whatsapp.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$admin = require_admin_api();
$data = read_json_input();
$csrf = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verify_csrf_token(is_string($csrf) ? $csrf : null)) {
    json_response(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.'], 403);
}

$config = get_whatsapp_cloud_config();
if (!$config['enabled']) {
    json_response([
        'ok' => false,
        'error' => 'WhatsApp Business Cloud API is not configured. Set WHATSAPP_CLOUD_ACCESS_TOKEN and WHATSAPP_CLOUD_PHONE_NUMBER_ID, or use Click-to-Chat.',
    ], 400);
}

$customerName = trim((string) ($data['customer_name'] ?? ''));
$rawMobile = trim((string) ($data['mobile_number'] ?? ''));
$tokenNumber = trim((string) ($data['token_number'] ?? ''));
$timing = trim((string) ($data['timing'] ?? date('h:i A')));

if ($customerName === '' || $tokenNumber === '') {
    json_response(['ok' => false, 'error' => 'Customer name and token number are required.'], 422);
}

$mobile = normalize_mobile($rawMobile);
if ($mobile === null || $mobile === '') {
    json_response(['ok' => false, 'error' => 'Please enter a valid mobile number with country code.'], 422);
}

$messageBody = format_whatsapp_message($tokenNumber, $timing);
$recipientDigits = mobile_digits_for_whatsapp($mobile);

$endpoint = sprintf(
    'https://graph.facebook.com/%s/%s/messages',
    rawurlencode($config['api_version']),
    rawurlencode($config['phone_number_id'])
);

$payload = json_encode([
    'messaging_product' => 'whatsapp',
    'to' => $recipientDigits,
    'type' => 'text',
    'text' => [
        'preview_url' => false,
        'body' => $messageBody,
    ],
], JSON_UNESCAPED_UNICODE);

$ch = curl_init($endpoint);
if ($ch === false) {
    json_response(['ok' => false, 'error' => 'Failed to initialize HTTP client for Cloud API.'], 500);
}

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $config['access_token'],
        'Content-Type: application/json',
    ],
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_TIMEOUT => 15,
]);

$responseBody = curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);

$success = $curlError === '' && $httpCode >= 200 && $httpCode < 300;
$statusLabel = $success ? 'Sent via Cloud API' : 'Failed (' . ($curlError !== '' ? 'Network' : "HTTP {$httpCode}") . ')';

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
            (token_id, token_number, customer_name, mobile_number, message_body, delivery_method, delivery_status, api_response, sent_by)
         VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $logStmt->execute([
        $tokenId,
        $tokenNumber,
        $customerName,
        $mobile,
        $messageBody,
        'cloud_api',
        $statusLabel,
        $curlError !== '' ? $curlError : (string) $responseBody,
        $admin['username'],
    ]);
} catch (Throwable $ex) {
    error_log('send_whatsapp_api log error: ' . $ex->getMessage());
}

if (!$success) {
    json_response([
        'ok' => false,
        'error' => $curlError !== ''
            ? 'Cloud API connection error: ' . $curlError
            : 'WhatsApp Cloud API returned HTTP ' . $httpCode . '.',
    ], 502);
}

json_response([
    'ok' => true,
    'message' => "WhatsApp alert sent automatically to {$mobile} via Cloud API!",
]);
