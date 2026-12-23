<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';

$admin = require_admin('admin.php');

$pageTitle = 'Admin Dashboard | Royal Palace';
$activePage = 'admin';
$pageScripts = ['assets/js/admin.js'];

$lastTokenFlash = $_SESSION['last_generated_token'] ?? null;
unset($_SESSION['last_generated_token']);
$highlightToken = is_array($lastTokenFlash) ? (string) ($lastTokenFlash['token_number'] ?? '') : '';

$pdo = get_db();
$snapshot = get_queue_snapshot($pdo, null, null, 120);
$serving = $snapshot['serving'];
$counts = $snapshot['counts'];
$queueRows = $snapshot['queue'];

require_once __DIR__ . '/includes/header.php';
?>
<div class="container" data-admin-wrap="1">
  <script>document.body.dataset.highlightToken = <?= json_encode($highlightToken) ?>;</script>

  <div class="admin-header-bar">
    <div>
      <span class="page-top-tag">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3 7h7l-5.5 4.5L18.5 21 12 16.8 5.5 21l2-7.5L2 9h7z"/></svg>
        Royal Palace Queue Control
      </span>
      <h1 class="page-title-main">ADMIN DASHBOARD</h1>
    </div>
    <div class="live-indicator">
      <span class="pulse-dot"></span>
      <span id="adminLastSync">Updated <?= e($snapshot['server_time']) ?></span>
    </div>
  </div>

  <?php if (is_array($lastTokenFlash) && !empty($lastTokenFlash['token_number'])): ?>
    <div class="alert alert-success" role="status">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
      <span>
        New customer token saved! <strong><?= e($lastTokenFlash['token_number']) ?></strong> &ndash;
        <?= e($lastTokenFlash['customer_name']) ?> (<?= e($lastTokenFlash['service']) ?>, <?= e($lastTokenFlash['timing']) ?>)
        is now <strong><?= e($lastTokenFlash['status']) ?></strong>.
      </span>
    </div>
  <?php endif; ?>

  <!-- Four Dashboard Cards in One Horizontal Row -->
  <section class="dashboard-cards" aria-label="Dashboard Summary Cards">
    <!-- Card 1: Customer Service -->
    <article class="dash-card card-service">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Customer Service</h2>
        <span class="dash-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </span>
      </div>
      <div>
        <p class="card-service-line">Current Token: <span id="adminServingToken"><?= e($serving['token_number'] ?? '—') ?></span></p>
        <p class="card-service-line">Customer Name: <span id="adminServingName"><?= e($serving['customer_name'] ?? 'No active guest') ?></span></p>
      </div>
    </article>

    <!-- Card 2: Waiting Customers -->
    <article class="dash-card card-waiting">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Waiting Customers</h2>
        <span class="dash-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </span>
      </div>
      <div>
        <p class="dash-metric" id="adminWaitingCount"><?= e($counts['waiting']) ?> Customers</p>
        <p class="dash-sub">Currently waiting in queue</p>
      </div>
    </article>

    <!-- Card 3: Total Served -->
    <article class="dash-card card-served">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Total Served</h2>
        <span class="dash-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg>
        </span>
      </div>
      <div>
        <p class="dash-metric" id="adminServedCount"><?= e($counts['completed']) ?> Customers</p>
        <p class="dash-sub">Completed hospitality visits</p>
      </div>
    </article>

    <!-- Card 4: Call to Next -->
    <article class="dash-card card-next">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Call to Next</h2>
        <span class="dash-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        </span>
      </div>
      <div>
        <button type="button" class="btn btn-blue w-full" id="callNextBtn">
          <span>Call Next Customer</span>
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
        <p class="dash-sub text-center mt-2">Completes current &amp; calls next</p>
      </div>
    </article>
  </section>

  <!-- Queue Overview Section -->
  <section class="panel" aria-label="Queue Overview">
    <div class="panel-head">
      <h2 class="panel-title">QUEUE OVERVIEW</h2>
      <div class="queue-controls">
        <input type="search" id="queueSearch" class="search-input" placeholder="Search token, name, service..." aria-label="Search queue">
        <div class="filter-pills" role="group" aria-label="Filter queue status">
          <button type="button" class="filter-btn active" data-filter="All">All</button>
          <button type="button" class="filter-btn" data-filter="Serving">Serving</button>
          <button type="button" class="filter-btn" data-filter="Waiting">Waiting</button>
          <button type="button" class="filter-btn" data-filter="Completed">Completed</button>
        </div>
      </div>
    </div>

    <div class="table-wrap">
      <table class="queue-table">
        <thead>
          <tr>
            <th>Token Number</th>
            <th>Customer Name</th>
            <th>Timing</th>
            <th>Status</th>
            <th>Mobile</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody id="queueTableBody">
          <?php if (empty($queueRows)): ?>
            <tr><td colspan="6" class="empty-state">No customers in the queue yet.</td></tr>
          <?php else: ?>
            <?php foreach ($queueRows as $row): ?>
              <?php
                $badgeCls = $row['status'] === 'Serving'
                  ? 'status-serving'
                  : ($row['status'] === 'Completed' ? 'status-completed' : 'status-waiting');
                $trClasses = [];
                if ($row['status'] === 'Serving') $trClasses[] = 'row-serving';
                if ($highlightToken !== '' && $row['token_number'] === $highlightToken) $trClasses[] = 'row-highlight';
              ?>
              <tr class="<?= e(implode(' ', $trClasses)) ?>">
                <td><span class="token-chip"><?= e($row['token_number']) ?></span></td>
                <td>
                  <strong><?= e($row['customer_name']) ?></strong>
                  <div class="service-tag"><?= e($row['service']) ?></div>
                </td>
                <td><?= e($row['timing']) ?></td>
                <td>
                  <span class="status-badge <?= e($badgeCls) ?>">
                    <span class="s-dot"></span><?= e($row['status']) ?>
                  </span>
                </td>
                <td><?= e($row['mobile_number'] ?: '—') ?></td>
                <td>
                  <div class="row-actions">
                    <?php if ($row['status'] !== 'Completed'): ?>
                      <button type="button" class="btn btn-outline-blue btn-sm js-mark-status" data-id="<?= (int) $row['id'] ?>" data-status="Completed">Complete</button>
                    <?php endif; ?>
                    <?php if ($row['status'] === 'Waiting'): ?>
                      <button type="button" class="btn btn-blue btn-sm js-mark-status" data-id="<?= (int) $row['id'] ?>" data-status="Serving">Serve</button>
                    <?php endif; ?>
                    <a class="btn btn-green btn-sm" href="whatsapp.php?token=<?= urlencode($row['token_number']) ?>">Alert</a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="proceed-bar">
      <a href="index.php" class="btn btn-outline-blue">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
        <span>Add New Token</span>
      </a>
      <a href="display.php" class="btn btn-green btn-lg">
        <span>PROCEED</span>
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
    </div>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
