  </main>
  <footer class="site-footer">
    <div class="container footer-inner">
      <div class="footer-brand">
        <strong>Royal Palace</strong> &bull; Digital Queue Management System
      </div>
      <div class="footer-links">
        <a href="index.php">Get Token</a>
        <a href="admin.php">Admin</a>
        <a href="display.php">Display Board</a>
        <a href="whatsapp.php">WhatsApp Alert</a>
      </div>
      <div class="footer-copy">&copy; <?= date('Y') ?> Royal Palace Hospitality</div>
    </div>
  </footer>

  <div class="toast-container" id="toastContainer" aria-live="polite" aria-atomic="true"></div>
  <script src="assets/js/common.js"></script>
  <?php if (!empty($pageScripts) && is_array($pageScripts)): ?>
    <?php foreach ($pageScripts as $script): ?>
      <script src="<?= e($script) ?>"></script>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
