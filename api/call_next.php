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

try {
    $pdo = get_db();
    $pdo->beginTransaction();

    $now = date('Y-m-d H:i:s');

    // Complete any currently serving token(s)
    $completeStmt = $pdo->prepare(
        "UPDATE queue_tokens
         SET status = 'Completed', completed_at = ?
         WHERE status = 'Serving'"
    );
    $completeStmt->execute([$now]);
    $completedPrev = $completeStmt->rowCount();

    // Find next waiting token in queue order
    $nextStmt = $pdo->query(
        "SELECT id, token_number, customer_name, mobile_number, service, timing
         FROM queue_tokens
         WHERE status = 'Waiting'
         ORDER BY id ASC
         LIMIT 1
         FOR UPDATE"
    );
    $next = $nextStmt->fetch();

    if ($next) {
        $promoteStmt = $pdo->prepare(
            "UPDATE queue_tokens
             SET status = 'Serving', served_at = ?
             WHERE id = ?"
        );
        $promoteStmt->execute([$now, (int) $next['id']]);
        $message = "Now serving {$next['token_number']} – {$next['customer_name']}.";
    } else {
        $message = $completedPrev > 0
            ? 'Previous customer marked Completed. No more customers waiting in queue!'
            : 'No waiting customers in the queue.';
    }

    $pdo->commit();

    $snapshot = get_queue_snapshot($pdo, null, null, 120);
    $snapshot['ok'] = true;
    $snapshot['called'] = $next ?: null;
    $snapshot['message'] = $message;
    json_response($snapshot);
} catch (Throwable $ex) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('call_next error: ' . $ex->getMessage());
    json_response(['ok' => false, 'error' => 'Could not call next customer.'], 500);
}
