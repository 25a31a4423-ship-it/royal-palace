<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';

start_secure_session();

$allowedNext = ['admin.php', 'whatsapp.php'];
$next = isset($_GET['next']) && in_array($_GET['next'], $allowedNext, true)
    ? (string) $_GET['next']
    : 'admin.php';
$tokenParam = isset($_GET['token']) ? trim((string) $_GET['token']) : '';

if (is_admin_logged_in()) {
    $target = $tokenParam !== '' && $next === 'whatsapp.php'
        ? $next . '?token=' . urlencode($tokenParam)
        : $next;
    header('Location: ' . $target);
    exit;
}

$error = null;
$lastTokenFlash = $_SESSION['last_generated_token'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $postNext = isset($_POST['next']) && in_array($_POST['next'], $allowedNext, true)
        ? (string) $_POST['next']
        : 'admin.php';
    $postToken = isset($_POST['token']) ? trim((string) $_POST['token']) : '';

    if (!verify_csrf_token(is_string($csrf) ? $csrf : null)) {
        $error = 'Security check failed. Please try signing in again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $pdo = get_db();
            $stmt = $pdo->prepare('SELECT id, username, password_hash, full_name FROM admins WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, (string) $admin['password_hash'])) {
                login_admin($admin);
                $target = $postToken !== '' && $postNext === 'whatsapp.php'
                    ? $postNext . '?token=' . urlencode($postToken)
                    : $postNext;
                header('Location: ' . $target);
                exit;
            }
            $error = 'Invalid admin username or password.';
        } catch (Throwable $ex) {
            error_log('login error: ' . $ex->getMessage());
            $error = 'Database error while signing in. Please verify XAMPP MySQL is running.';
        }
    }
    $next = $postNext;
    $tokenParam = $postToken;
}

$pageTitle = 'Admin Login | Royal Palace';
$activePage = '';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container">
  <section class="login-shell" aria-label="Admin Sign In">
    <div class="login-crest" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 18h18l-2-10-4.5 4L12 5l-2.5 7L5 8l-2 10z"/>
        <path d="M5 21h14"/>
      </svg>
    </div>

    <div class="text-center" style="margin-bottom:22px;">
      <h1 class="page-title-main" style="font-size:1.75rem; margin-top:0;">Admin Sign In</h1>
      <p style="margin:0; font-size:0.9rem; color:var(--rp-text-muted);">
        Sign in to access the Royal Palace Admin Dashboard &amp; WhatsApp Alert console.
      </p>
    </div>

    <?php if (is_array($lastTokenFlash) && !empty($lastTokenFlash['token_number'])): ?>
      <div class="alert alert-success" role="status">
        <span>
          Token <strong><?= e($lastTokenFlash['token_number']) ?></strong> saved for
          <strong><?= e($lastTokenFlash['customer_name']) ?></strong>! Sign in below to manage the queue.
        </span>
      </div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= e(get_csrf_token()) ?>">
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <input type="hidden" name="token" value="<?= e($tokenParam) ?>">

      <div class="form-group">
        <label class="form-label" for="loginUsername">Admin Username</label>
        <input type="text" id="loginUsername" name="username" class="form-control" placeholder="Enter username" required autofocus>
      </div>

      <div class="form-group">
        <label class="form-label" for="loginPassword">Password</label>
        <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Enter password" required>
      </div>

      <button type="submit" class="btn btn-green btn-lg w-full">
        <span>Sign In to Dashboard</span>
      </button>
    </form>

    <div class="demo-creds-box">
      <strong>Default Admin Credentials:</strong><br>
      Username: <code>admin</code> &nbsp;&bull;&nbsp; Password: <code>royalpalace</code>
    </div>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
