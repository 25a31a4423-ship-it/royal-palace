<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';

$pageTitle = 'Customer – Get Token | Royal Palace';
$activePage = 'index';
$pageScripts = ['assets/js/customer.js'];

$services = [];
$currentToken = 'A012';
$waitingCount = 23;
$servedCount = 45;
$dbError = null;

try {
    $pdo = get_db();
    $services = get_active_services($pdo);
    $snapshot = get_queue_snapshot($pdo, 'Active', null, 5);
    $currentToken = $snapshot['serving']['token_number'] ?? 'A001';
    $waitingCount = $snapshot['counts']['waiting'];
    $servedCount = $snapshot['counts']['completed'];
} catch (Throwable $ex) {
    $dbError = 'Database connection unavailable. Please make sure XAMPP MySQL is running and database.sql has been imported.';
    error_log('index.php DB error: ' . $ex->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="container">
  <section class="customer-shell" aria-label="Customer Token Registration">
    <div class="customer-hero">
      <h1 class="customer-heading-top">Customer &ndash; Get Token</h1>
      <h2 class="welcome-title">WELCOME TO ROYAL PALACE</h2>
      <p class="welcome-subtitle">
        Skip the physical line and enjoy effortless hospitality. Generate your digital queue token and we will call you promptly.
      </p>
    </div>

    <div class="customer-body">
      <?php if ($dbError): ?>
        <div class="alert alert-error" role="alert"><?= e($dbError) ?></div>
      <?php endif; ?>

      <div id="customerFormAlert" class="alert" style="display:none;" role="status"></div>

      <p class="prompt-text">Please Enter Your Name</p>

      <form id="tokenForm" novalidate autocomplete="off">
        <div class="form-group">
          <label class="form-label" for="customerName">Customer Name</label>
          <input
            type="text"
            id="customerName"
            name="customer_name"
            class="form-control"
            placeholder="Enter your full name"
            maxlength="80"
            required
          >
          <div class="form-error" id="nameError"></div>
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label" for="serviceSelect">Select Service</label>
            <select id="serviceSelect" name="service" class="form-control" required>
              <option value="">-- Choose a Service --</option>
              <?php foreach ($services as $svc): ?>
                <option value="<?= e($svc['name']) ?>"><?= e($svc['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-error" id="serviceError"></div>
          </div>

          <div class="form-group">
            <label class="form-label" for="customerMobile">
              Mobile Number <span class="optional-tag">(Optional for WhatsApp)</span>
            </label>
            <input
              type="tel"
              id="customerMobile"
              name="mobile_number"
              class="form-control"
              placeholder="+91 98765 43210"
              maxlength="20"
            >
            <div class="form-error" id="mobileError"></div>
          </div>
        </div>

        <!-- Sky-Blue Token Box -->
        <div class="token-sky-box" id="tokenSkyBox" aria-live="polite">
          <div class="token-box-kicker">Royal Palace Digital Queue</div>
          <p class="token-box-value">Your Token: <span id="displayTokenNumber"><?= e($currentToken) ?></span></p>
          <p class="token-box-thanks">Thank You!</p>
          <p class="token-box-wait">Please wait. We will serve you shortly.</p>
          <div class="token-box-meta" id="tokenBoxMeta">
            <span>Now Serving: <?= e($currentToken) ?></span>
            <span>&bull;</span>
            <span>Live Queue Active</span>
          </div>
        </div>

        <div class="customer-quick-stats">
          <div class="mini-stat">
            <strong><?= e($currentToken) ?></strong>
            <span>Currently Serving</span>
          </div>
          <div class="mini-stat">
            <strong id="customerWaitingStat"><?= e($waitingCount) ?></strong>
            <span>Waiting Customers</span>
          </div>
          <div class="mini-stat">
            <strong><?= e($servedCount) ?></strong>
            <span>Total Served</span>
          </div>
        </div>

        <div class="proceed-bar">
          <button type="button" class="btn btn-outline-blue" id="generateTokenBtn">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            <span>Get My Token</span>
          </button>
          <button type="submit" class="btn btn-green btn-lg" id="proceedBtn">
            <span>PROCEED</span>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </button>
        </div>
      </form>
    </div>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
