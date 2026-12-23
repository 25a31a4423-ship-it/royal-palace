<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

start_secure_session();
$adminUser = current_admin();
$activePage = $activePage ?? 'index';
$pageTitle = $pageTitle ?? 'Royal Palace – Digital Queue Management';
$bodyClass = $bodyClass ?? '';
$csrfToken = get_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e($csrfToken) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= e($bodyClass) ?>">
  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand" aria-label="Royal Palace Home">
        <span class="brand-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 18h18l-2-10-4.5 4L12 5l-2.5 7L5 8l-2 10z"/>
            <path d="M5 21h14"/>
          </svg>
        </span>
        <span class="brand-text">
          <span class="brand-name">ROYAL PALACE</span>
          <span class="brand-sub">Digital Queue Management</span>
        </span>
      </a>

      <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle Navigation" aria-expanded="false">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="3" y1="6" x2="21" y2="6"/>
          <line x1="3" y1="12" x2="21" y2="12"/>
          <line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
      </button>

      <nav class="site-nav" id="siteNav" aria-label="Main Navigation">
        <a href="index.php" class="nav-link <?= $activePage === 'index' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h4M7 14h6M16 10h1"/></svg>
          <span>Get Token</span>
        </a>
        <a href="admin.php" class="nav-link <?= $activePage === 'admin' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
          <span>Admin Dashboard</span>
        </a>
        <a href="display.php" class="nav-link <?= $activePage === 'display' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
          <span>Display Board</span>
        </a>
        <a href="whatsapp.php" class="nav-link <?= $activePage === 'whatsapp' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
          <span>WhatsApp Alert</span>
        </a>

        <div class="nav-auth">
          <?php if ($adminUser): ?>
            <span class="session-pill" title="Signed in as <?= e($adminUser['full_name']) ?>">
              <span class="dot-online"></span>
              <?= e($adminUser['username']) ?>
            </span>
            <a href="logout.php" class="btn-auth btn-logout">Logout</a>
          <?php else: ?>
            <a href="login.php" class="btn-auth btn-login">Admin Login</a>
          <?php endif; ?>
        </div>
      </nav>
    </div>
  </header>
  <main class="page-main">
