<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

require_admin_api();
$data = read_json_input();
$csrf = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verify_csrf_token(is_string($csrf) ? $csrf : null)) {
    json_response(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.'], 403);
}

$tokenId = (int) ($data['token_id'] ?? 0);
$newStatus = trim((string) ($data['status'] ?? ''));
$allowedStatuses = ['Waiting', 'Serving', 'Completed'];

if ($tokenId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
    json_response(['ok' => false, 'error' => 'Invalid token ID or status.'], 422);
}

try {
    $pdo = get_db();
    $pdo->beginTransaction();

    $findStmt = $pdo->prepare('SELECT id, token_number, customer_name FROM queue_tokens WHERE id = ? FOR UPDATE');
    $findStmt->execute([$tokenId]);
    $row = $findStmt->fetch();
    if (!$row) {
        $pdo->rollBack();
        json_response(['ok' => false, 'error' => 'Token not found.'], 404);
    }

    $now = date('Y-m-d H:i:s');
    if ($newStatus === 'Serving') {
        $pdo->prepare("UPDATE queue_tokens SET status = 'Completed', completed_at = ? WHERE status = 'Serving' AND id <> ?")
            ->execute([$now, $tokenId]);
        $pdo->prepare("UPDATE queue_tokens SET status = 'Serving', served_at = ?, completed_at = NULL WHERE id = ?")
            ->execute([$now, $tokenId]);
    } elseif ($newStatus === 'Completed') {
        $pdo->prepare("UPDATE queue_tokens SET status = 'Completed', completed_at = ? WHERE id = ?")
            ->execute([$now, $tokenId]);
    } else {
        $pdo->prepare("UPDATE queue_tokens SET status = 'Waiting', completed_at = NULL WHERE id = ?")
            ->execute([$tokenId]);
    }

    $pdo->commit();

    $snapshot = get_queue_snapshot($pdo, null, null, 120);
    $snapshot['ok'] = true;
    $snapshot['message'] = "Token {$row['token_number']} marked as {$newStatus}.";
    json_response($snapshot);
} catch (Throwable $ex) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('update_status error: ' . $ex->getMessage());
    json_response(['ok' => false, 'error' => 'Could not update token status.'], 500);
}
