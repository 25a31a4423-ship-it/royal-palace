<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/whatsapp.php';

$admin = require_admin('whatsapp.php');

$pageTitle = 'Customer Notification – WhatsApp Alert | Royal Palace';
$activePage = 'whatsapp';
$pageScripts = ['assets/js/whatsapp.js'];

$pdo = get_db();
$cloudConfig = get_whatsapp_cloud_config();

// Load selectable tokens (Serving + Waiting first, then recent Completed)
$tokensStmt = $pdo->query(
    "SELECT id, token_number, customer_name, mobile_number, service, timing, status
     FROM queue_tokens
     ORDER BY CASE status WHEN 'Serving' THEN 0 WHEN 'Waiting' THEN 1 ELSE 2 END,
              CASE WHEN status IN ('Serving', 'Waiting') THEN id ELSE -id END ASC
     LIMIT 60"
);
$selectableTokens = $tokensStmt->fetchAll();

// Pick selected token from ?token=... or default to current Serving token
$requestedToken = isset($_GET['token']) ? trim((string) $_GET['token']) : '';
$selected = null;

if ($requestedToken !== '') {
    $findStmt = $pdo->prepare(
        'SELECT id, token_number, customer_name, mobile_number, service, timing, status
         FROM queue_tokens WHERE token_number = ? LIMIT 1'
    );
    $findStmt->execute([$requestedToken]);
    $selected = $findStmt->fetch() ?: null;
}

if (!$selected && !empty($selectableTokens)) {
    $selected = $selectableTokens[0];
}

if (!$selected) {
    $selected = [
        'token_number' => 'A012',
        'customer_name' => 'Likitha',
        'mobile_number' => '+919849000012',
        'service' => 'Check-In / Reception',
        'timing' => date('h:i A'),
        'status' => 'Serving',
    ];
}

$previewMessage = format_whatsapp_message($selected['token_number'], $selected['timing']);

// Recent notification logs
$logsStmt = $pdo->query(
    'SELECT token_number, customer_name, mobile_number, delivery_method, delivery_status, sent_by, created_at
     FROM whatsapp_logs
     ORDER BY id DESC
     LIMIT 10'
);
$waLogs = $logsStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="container">
  <div class="admin-header-bar">
    <div>
      <span class="page-top-tag">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
        WhatsApp Alert System
      </span>
      <h1 class="page-title-main">CUSTOMER NOTIFICATION</h1>
    </div>
    <a href="display.php" class="btn btn-outline-blue">
      &larr; Back to Display Board
    </a>
  </div>

  <div class="wa-grid">
    <!-- Left Column: Notification Form -->
    <section class="wa-card" aria-label="WhatsApp Notification Form">
      <div class="token-display-banner">
        <div>
          <div class="label">Customer Token Number</div>
          <div class="token-val" id="waTokenBannerVal"><?= e($selected['token_number']) ?></div>
        </div>
        <span class="time-pill" id="waTokenBannerTime"><?= e($selected['timing']) ?></span>
      </div>

      <form id="whatsappForm" novalidate autocomplete="off">
        <input type="hidden" id="waTokenNumber" value="<?= e($selected['token_number']) ?>">
        <input type="hidden" id="waTiming" value="<?= e($selected['timing']) ?>">

        <div class="form-group">
          <label class="form-label" for="tokenSelector">Select Customer from Queue</label>
          <select id="tokenSelector" class="form-control">
            <?php foreach ($selectableTokens as $tok): ?>
              <option
                value="<?= e($tok['token_number']) ?>"
                data-token="<?= e($tok['token_number']) ?>"
                data-name="<?= e($tok['customer_name']) ?>"
                data-mobile="<?= e($tok['mobile_number'] ?? '') ?>"
                data-timing="<?= e($tok['timing']) ?>"
                <?= $tok['token_number'] === $selected['token_number'] ? 'selected' : '' ?>
              >
                <?= e($tok['token_number']) ?> &ndash; <?= e($tok['customer_name']) ?> (<?= e($tok['status']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="waCustomerName">Enter Customer Name</label>
          <input
            type="text"
            id="waCustomerName"
            name="customer_name"
            class="form-control"
            value="<?= e($selected['customer_name']) ?>"
            placeholder="e.g. Likitha"
            required
          >
          <div class="form-error" id="waNameError"></div>
        </div>

        <div class="form-group">
          <label class="form-label" for="waMobileNumber">Enter Mobile Number (with country code)</label>
          <input
            type="tel"
            id="waMobileNumber"
            name="mobile_number"
            class="form-control"
            value="<?= e($selected['mobile_number'] ?? '') ?>"
            placeholder="e.g. +919876543210"
            required
          >
          <div class="form-error" id="waMobileError"></div>
        </div>

        <button type="submit" class="btn btn-whatsapp btn-lg w-full" id="sendWaBtn">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
          <span>SEND WHATSAPP MESSAGE</span>
        </button>

        <div id="waResultBox" style="display:none;"></div>

        <!-- Optional WhatsApp Business Cloud API Backend Panel -->
        <div class="cloud-api-box">
          <div class="cloud-api-head">
            <span>Optional: WhatsApp Business Cloud API</span>
            <span class="cloud-status-pill <?= $cloudConfig['enabled'] ? 'ready' : 'off' ?>">
              <?= $cloudConfig['enabled'] ? 'Configured' : 'Not Configured' ?>
            </span>
          </div>
          <p style="margin:8px 0 10px; font-size:0.82rem; color:var(--rp-text-muted); line-height:1.45;">
            Click-to-Chat (<code>wa.me</code>) works immediately with zero setup. To send automatically via Meta's Cloud API, set
            <code>WHATSAPP_CLOUD_ACCESS_TOKEN</code> and <code>WHATSAPP_CLOUD_PHONE_NUMBER_ID</code> in Apache/XAMPP env variables or <code>config/whatsapp.php</code>.
          </p>
          <button
            type="button"
            class="btn btn-outline-blue btn-sm"
            id="sendCloudBtn"
            <?= $cloudConfig['enabled'] ? '' : 'disabled' ?>
          >
            Send Automatically via Cloud API
          </button>
        </div>
      </form>
    </section>

    <!-- Right Column: Live WhatsApp Message Preview -->
    <aside class="wa-card" aria-label="WhatsApp Message Preview">
      <h2 class="panel-title mt-0" style="margin-bottom:16px;">Message Preview</h2>

      <div class="wa-phone-shell">
        <div class="wa-phone-header">
          <span class="wa-avatar">RP</span>
          <div>
            <div style="font-weight:800; font-size:0.96rem;">Royal Palace Hospitality</div>
            <div style="font-size:0.74rem; opacity:0.88;">Official Queue Alert &bull; Online</div>
          </div>
        </div>
        <div class="wa-chat-bg">
          <div class="wa-bubble" id="waMessagePreview"><?= e($previewMessage) ?></div>
          <div class="wa-bubble-meta" style="padding-right:10px;">
            <span><?= e($selected['timing']) ?></span>
            <span style="color:#0284c7; font-weight:800;">&#10003;&#10003;</span>
          </div>
        </div>
      </div>

      <div class="proceed-bar" style="justify-content:space-between;">
        <a href="admin.php" class="btn btn-outline-blue btn-sm">Admin Dashboard</a>
        <a href="index.php" class="btn btn-blue btn-sm">New Customer Token</a>
      </div>
    </aside>
  </div>

  <!-- Recent Notification Logs -->
  <section class="panel logs-section" aria-label="Recent WhatsApp Alerts">
    <div class="panel-head">
      <h2 class="panel-title">Recent Notification Logs</h2>
    </div>
    <div class="table-wrap">
      <table class="queue-table">
        <thead>
          <tr>
            <th>Token</th>
            <th>Customer Name</th>
            <th>Mobile Number</th>
            <th>Method</th>
            <th>Status</th>
            <th>Sent By</th>
            <th>Timestamp</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($waLogs)): ?>
            <tr><td colspan="7" class="empty-state">No WhatsApp alerts sent yet. Click "SEND WHATSAPP MESSAGE" above to log your first notification!</td></tr>
          <?php else: ?>
            <?php foreach ($waLogs as $log): ?>
              <tr>
                <td><span class="token-chip"><?= e($log['token_number']) ?></span></td>
                <td><?= e($log['customer_name']) ?></td>
                <td><?= e($log['mobile_number']) ?></td>
                <td><?= $log['delivery_method'] === 'cloud_api' ? 'Cloud API' : 'Click-to-Chat' ?></td>
                <td><span class="status-badge status-completed"><span class="s-dot"></span><?= e($log['delivery_status']) ?></span></td>
                <td><?= e($log['sent_by'] ?: '—') ?></td>
                <td><?= e($log['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
