<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';

$pageTitle = 'Token Display Board | Royal Palace';
$activePage = 'display';
$bodyClass = 'display-page';
$pageScripts = ['assets/js/display.js'];

$pdo = get_db();
$snapshot = get_queue_snapshot($pdo, null, null, 10);
$serving = $snapshot['serving'];
$upNext = array_slice($snapshot['up_next'], 0, 4);

require_once __DIR__ . '/includes/header.php';
?>
<div class="container">
  <section class="board-wrap" aria-label="Digital Token Display Board">
    <div class="board-top">
      <div>
        <h1 class="board-title">ROYAL PALACE</h1>
        <p class="board-subtitle">Live Digital Queue Display Board &bull; <span id="boardWaitingCount"><?= e($snapshot['counts']['waiting']) ?> Waiting</span></p>
      </div>

      <div class="board-meta">
        <button type="button" class="board-tool-btn" id="soundToggleBtn" title="Toggle chime when token changes">
          Chime: OFF
        </button>
        <button type="button" class="board-tool-btn" id="fullscreenBtn" title="Toggle fullscreen lobby display">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
          <span>Fullscreen</span>
        </button>
        <div class="board-clock">
          <span class="time" id="boardClockTime"><?= e($snapshot['server_time']) ?></span>
          <span class="date" id="boardClockDate"><?= e($snapshot['server_date']) ?></span>
        </div>
      </div>
    </div>

    <div class="board-grid">
      <!-- NOW SERVING -->
      <article class="now-serving-card" id="nowServingCard" aria-live="polite">
        <div class="now-serving-label">
          <span class="pulse-dot"></span>
          <span>NOW SERVING</span>
        </div>

        <div class="now-token-caption">Token Number</div>
        <p class="now-token-number" id="boardTokenNumber"><?= e($serving['token_number'] ?? '—') ?></p>

        <div class="now-token-caption">Customer Name</div>
        <p class="now-customer-name" id="boardCustomerName"><?= e(strtoupper($serving['customer_name'] ?? 'PLEASE WAIT')) ?></p>

        <div class="now-meta-chips">
          <span class="now-chip" id="boardService"><?= e($serving['service'] ?? 'Reception Desk') ?></span>
          <span class="now-chip" id="boardTiming"><?= e($serving['timing'] ?? '—') ?></span>
        </div>
      </article>

      <!-- UP NEXT -->
      <aside class="up-next-card" aria-label="Up Next Customers">
        <h2 class="up-next-heading">
          <span>UP NEXT</span>
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </h2>

        <ol class="up-next-list" id="boardUpNextList">
          <?php if (empty($upNext)): ?>
            <li class="up-next-item">
              <span class="up-next-text">No customers currently waiting</span>
            </li>
          <?php else: ?>
            <?php foreach ($upNext as $i => $item): ?>
              <?php $isServing = $item['status'] === 'Serving'; ?>
              <li class="up-next-item <?= $isServing ? 'is-serving' : '' ?>">
                <div class="up-next-left">
                  <span class="up-next-index"><?= $i + 1 ?></span>
                  <span class="up-next-text"><?= e($item['token_number']) ?> &ndash; <?= e($item['customer_name']) ?></span>
                </div>
                <span class="up-next-badge"><?= $isServing ? 'Serving' : 'Waiting' ?></span>
              </li>
            <?php endforeach; ?>
          <?php endif; ?>
        </ol>
      </aside>
    </div>

    <div class="proceed-bar">
      <a href="admin.php" class="board-tool-btn" style="padding:14px 22px; font-size:0.94rem;">
        &larr; Admin Dashboard
      </a>
      <a href="whatsapp.php" class="btn btn-green btn-lg" id="boardNextBtn">
        <span>NEXT</span>
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
    </div>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
