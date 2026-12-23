<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$status = isset($_GET['status']) ? trim((string) $_GET['status']) : null;
$search = isset($_GET['search']) ? trim((string) $_GET['search']) : null;
$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 100;

try {
    $pdo = get_db();
    $snapshot = get_queue_snapshot($pdo, $status, $search, $limit);
    $snapshot['ok'] = true;
    json_response($snapshot);
} catch (Throwable $ex) {
    error_log('queue_status error: ' . $ex->getMessage());
    json_response(['ok' => false, 'error' => 'Unable to load queue status.'], 500);
}
