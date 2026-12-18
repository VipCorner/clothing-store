<?php
/**
 * FOOTER — closes the app shell.
 */
?>
    </main>

    <footer class="app-footer">
      <span>&copy; <?= date('Y') ?> <?= e(setting('store_name', 'Clothing Store')) ?></span>
      <span class="text-muted"><?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?></span>
    </footer>
  </div><!-- /.app-main -->
</div><!-- /.app-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
<?= $page_scripts ?? '' ?>
</body>
</html>