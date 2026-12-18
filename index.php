<?php
/**
 * DASHBOARD — real-time shop overview (Phase 1).
 * All figures come from live queries; empty shop = zeros, never dummy data.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$today = date('Y-m-d');

// ---------------------------------------------------------------------
// KPI queries (all prepared statements)
// ---------------------------------------------------------------------
$statsStmt = db()->prepare(
    'SELECT
        (SELECT COUNT(*) FROM products WHERE status = "active") AS total_products,
        (SELECT COUNT(*) FROM product_variants WHERE status = "active") AS total_variants,
        (SELECT COALESCE(SUM(current_stock), 0) FROM product_variants WHERE status = "active") AS total_stock,
        (SELECT COUNT(*) FROM sales WHERE sale_date = ? AND status = "completed") AS todays_sales_count,
        (SELECT COALESCE(SUM(grand_total), 0) FROM sales WHERE sale_date = ? AND status = "completed") AS todays_sales_amount,
        (SELECT COUNT(*) FROM purchases WHERE purchase_date = ? AND status = "completed") AS todays_purchase_count,
        (SELECT COALESCE(SUM(total_amount), 0) FROM purchases WHERE purchase_date = ? AND status = "completed") AS todays_purchase_amount
    ');
$statsStmt->execute([$today, $today, $today, $today]);
$stats = $statsStmt->fetch() ?: [];

$profitStmt = db()->prepare(
    'SELECT COALESCE(SUM(si.line_total - si.quantity * si.cost_of_goods), 0) AS gross_profit
     FROM sale_items si
     JOIN sales s ON s.sale_id = si.sale_id
     WHERE s.sale_date = ? AND s.status = "completed"'
);
$profitStmt->execute([$today]);
$todaysGrossProfit = (float) ($profitStmt->fetchColumn() ?: 0);

// Low stock list (variant below the alert level, product active)
$lowStock = db()->query(
    'SELECT v.variant_id, p.product_name, v.variant_sku, v.size, v.color, v.current_stock,
            COALESCE(NULLIF(v.min_stock_alert, 0), p.min_stock_alert) AS alert_level
     FROM product_variants v
     JOIN products p ON p.product_id = v.product_id
     WHERE v.status = "active" AND p.status = "active"
       AND v.current_stock <= COALESCE(NULLIF(v.min_stock_alert, 0), p.min_stock_alert)
     ORDER BY v.current_stock ASC
     LIMIT 10'
)->fetchAll();

// Recent transactions: latest sales + purchases merged
$recentSales = db()->query(
    'SELECT s.invoice_no AS doc_no, s.grand_total AS amount, s.sale_date, "sale" AS type,
            COALESCE(c.customer_name, "Walk-in customer") AS party
     FROM sales s LEFT JOIN customers c ON c.customer_id = s.customer_id
     ORDER BY s.sale_id DESC LIMIT 5'
)->fetchAll();

$recentPurchases = db()->query(
    'SELECT pu.invoice_no AS doc_no, pu.total_amount AS amount, pu.purchase_date AS sale_date,
            "purchase" AS type, COALESCE(sp.supplier_name, "Unknown supplier") AS party
     FROM purchases pu LEFT JOIN suppliers sp ON sp.supplier_id = pu.supplier_id
     ORDER BY pu.purchase_id DESC LIMIT 5'
)->fetchAll();

$recent = array_merge($recentSales, $recentPurchases);
usort($recent, fn ($a, $b) => strcmp($b['sale_date'] ?? '', $a['sale_date'] ?? ''));
$recent = array_slice($recent, 0, 6);

// Chart data: last 14 days sales vs purchases
$chartStmt = db()->prepare(
    'SELECT d AS day,
        (SELECT COALESCE(SUM(grand_total), 0) FROM sales
          WHERE sale_date = d AND status = "completed") AS sales_total,
        (SELECT COALESCE(SUM(total_amount), 0) FROM purchases
          WHERE purchase_date = d AND status = "completed") AS purchase_total
     FROM (
        SELECT DATE_SUB(CURDATE(), INTERVAL n DAY) AS d
        FROM (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL
              SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL
              SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL
              SELECT 12 UNION ALL SELECT 13) nums
     ) days
     ORDER BY d ASC'
);
$chartStmt->execute();
$chartRows = $chartStmt->fetchAll();
$chartLabels = array_map(fn ($r) => date('d M', strtotime($r['day'])), $chartRows);
$chartSales  = array_map(fn ($r) => (float) $r['sales_total'], $chartRows);
$chartBuy    = array_map(fn ($r) => (float) $r['purchase_total'], $chartRows);

$page_title = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-2">
  <div class="col-6 col-xl-2 col-md-4">
    <div class="card stat-card h-100"><div class="card-body">
      <div class="d-flex gap-3 align-items-center">
        <div class="stat-icon icon-amber"><i class="bi bi-box-seam"></i></div>
        <div>
          <div class="stat-value"><?= number_format((float) ($stats['total_products'] ?? 0)) ?></div>
          <div class="stat-label">Products</div>
        </div>
      </div>
    </div></div>
  </div>
  <div class="col-6 col-xl-2 col-md-4">
    <div class="card stat-card h-100"><div class="card-body">
      <div class="d-flex gap-3 align-items-center">
        <div class="stat-icon icon-purple"><i class="bi bi-grid-3x3-gap"></i></div>
        <div>
          <div class="stat-value"><?= number_format((float) ($stats['total_variants'] ?? 0)) ?></div>
          <div class="stat-label">Variants</div>
        </div>
      </div>
    </div></div>
  </div>
  <div class="col-6 col-xl-2 col-md-4">
    <div class="card stat-card h-100"><div class="card-body">
      <div class="d-flex gap-3 align-items-center">
        <div class="stat-icon icon-blue"><i class="bi bi-layers"></i></div>
        <div>
          <div class="stat-value"><?= number_format((float) ($stats['total_stock'] ?? 0)) ?></div>
          <div class="stat-label">In Stock (pcs)</div>
        </div>
      </div>
    </div></div>
  </div>
  <div class="col-6 col-xl-2 col-md-4">
    <div class="card stat-card h-100"><div class="card-body">
      <div class="d-flex gap-3 align-items-center">
        <div class="stat-icon icon-green"><i class="bi bi-cash-coin"></i></div>
        <div>
          <div class="stat-value"><?= currency((float) ($stats['todays_sales_amount'] ?? 0)) ?></div>
          <div class="stat-label">Today's Sales</div>
        </div>
      </div>
    </div></div>
  </div>
  <div class="col-6 col-xl-2 col-md-4">
    <div class="card stat-card h-100"><div class="card-body">
      <div class="d-flex gap-3 align-items-center">
        <div class="stat-icon icon-teal"><i class="bi bi-cart-dash"></i></div>
        <div>
          <div class="stat-value"><?= currency((float) ($stats['todays_purchase_amount'] ?? 0)) ?></div>
          <div class="stat-label">Today's Purchases</div>
        </div>
      </div>
    </div></div>
  </div>
  <div class="col-6 col-xl-2 col-md-4">
    <div class="card stat-card h-100"><div class="card-body">
      <div class="d-flex gap-3 align-items-center">
        <div class="stat-icon <?= $todaysGrossProfit >= 0 ? 'icon-green' : 'icon-red' ?>"><i class="bi bi-graph-up-arrow"></i></div>
        <div>
          <div class="stat-value"><?= currency($todaysGrossProfit) ?></div>
          <div class="stat-label">Est. Gross Profit</div>
        </div>
      </div>
    </div></div>
  </div>
</div>

<div class="row g-3">
  <!-- Sales / Purchase chart -->
  <div class="col-lg-8">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-graph-up me-2 text-muted"></i>Sales vs Purchases — Last 14 Days</span>
        <span class="badge text-bg-light text-muted"><?= count($chartRows) ?> days</span>
      </div>
      <div class="card-body">
        <div class="chart-box"><canvas id="salesChart"></canvas></div>
      </div>
    </div>
  </div>

  <!-- Low stock -->
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-exclamation-triangle text-danger me-2"></i>Low Stock Alert</span>
        <span class="badge text-bg-danger"><?= count($lowStock) ?></span>
      </div>
      <div class="card-body p-0">
        <?php if (!$lowStock): ?>
          <div class="text-center text-muted py-5">
            <i class="bi bi-check2-circle fs-1 d-block mb-2 text-success"></i>
            No low-stock items. Inventory levels are healthy.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead><tr><th>Product</th><th>Variant</th><th class="text-end">Stock</th></tr></thead>
              <tbody>
              <?php foreach ($lowStock as $v): ?>
                <tr>
                  <td class="fw-semibold"><?= e($v['product_name']) ?></td>
                  <td>
                    <div class="small"><?= e(trim(($v['size'] ?? '') . ' / ' . ($v['color'] ?? ''), ' /')) ?></div>
                    <div class="small text-muted"><?= e($v['variant_sku']) ?></div>
                  </td>
                  <td class="text-end">
                    <span class="badge badge-low-stock"><?= (int) $v['current_stock'] ?> pcs</span>
                    <div class="small text-muted">alert ≤ <?= (int) $v['alert_level'] ?></div>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Recent transactions -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header"><i class="bi bi-clock-history me-2 text-muted"></i>Recent Transactions</div>
      <div class="card-body p-0">
        <?php if (!$recent): ?>
          <div class="text-center text-muted py-5">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            No transactions yet. Start with <strong>Purchases</strong> (Phase 2) to build your inventory.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead><tr><th>Document</th><th>Party</th><th>Date</th><th>Type</th><th class="text-end">Amount</th></tr></thead>
              <tbody>
              <?php foreach ($recent as $r): ?>
                <tr>
                  <td class="fw-semibold"><?= e($r['doc_no']) ?></td>
                  <td><?= e($r['party']) ?></td>
                  <td><?= e(human_date($r['sale_date'])) ?></td>
                  <td>
                    <?php if ($r['type'] === 'sale'): ?>
                      <span class="badge text-bg-success">Sale</span>
                    <?php else: ?>
                      <span class="badge text-bg-primary">Purchase</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end fw-semibold"><?= currency((float) $r['amount']) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Quick status -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><i class="bi bi-info-circle me-2 text-muted"></i>Shop Status</div>
      <div class="card-body">
        <ul class="list-group list-group-flush">
          <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
            <span>Sales today</span><strong><?= (int) ($stats['todays_sales_count'] ?? 0) ?> invoices</strong>
          </li>
          <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
            <span>Purchases today</span><strong><?= (int) ($stats['todays_purchase_count'] ?? 0) ?> invoices</strong>
          </li>
          <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
            <span>Store</span><strong><?= e(setting('store_name', 'Not configured')) ?></strong>
          </li>
          <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
            <span>Logged in as</span><strong><?= e($_SESSION['full_name'] ?? '') ?> (<?= e(ucfirst($_SESSION['role_name'] ?? '')) ?>)</strong>
          </li>
        </ul>
        <div class="d-flex flex-wrap gap-2 mt-3">
          <a class="btn btn-sm btn-outline-dark" href="<?= url('sales.php?action=new') ?>"><i class="bi bi-cash-coin me-1"></i>New Sale</a>
          <a class="btn btn-sm btn-outline-dark" href="<?= url('purchases.php?action=new') ?>"><i class="bi bi-cart-plus me-1"></i>New Purchase</a>
          <a class="btn btn-sm btn-outline-dark" href="<?= url('inventory.php?action=low') ?>"><i class="bi bi-exclamation-triangle me-1"></i>Low Stock</a>
          <a class="btn btn-sm btn-outline-dark" href="<?= url('closing.php?action=summary') ?>"><i class="bi bi-calculator me-1"></i>Daily Closing</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
$chartData = ['labels' => $chartLabels, 'sales' => $chartSales, 'purchases' => $chartBuy];
$page_scripts = <<<'JS'
<script id="chart-data" type="application/json">__CHART_DATA__</script>
<script>
(function () {
  var payload = JSON.parse(document.getElementById('chart-data').textContent);
  var ctx = document.getElementById('salesChart').getContext('2d');
  var gradS = ctx.createLinearGradient(0, 0, 0, 300);
  gradS.addColorStop(0, 'rgba(217,119,6,.25)');
  gradS.addColorStop(1, 'rgba(217,119,6,0)');
  var gradP = ctx.createLinearGradient(0, 0, 0, 300);
  gradP.addColorStop(0, 'rgba(29,78,216,.20)');
  gradP.addColorStop(1, 'rgba(29,78,216,0)');
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: payload.labels,
      datasets: [
        { label: 'Sales (Tk)', data: payload.sales, borderColor: '#d97706',
          backgroundColor: gradS, fill: true, tension: .35, borderWidth: 2,
          pointRadius: 3 },
        { label: 'Purchases (Tk)', data: payload.purchases, borderColor: '#1d4ed8',
          backgroundColor: gradP, fill: true, tension: .35, borderWidth: 2,
          pointRadius: 3 }
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: { legend: { position: 'bottom' } },
      scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return v >= 1000 ? (v/1000) + 'k' : v; } } } }
    }
  });
})();
</script>
JS;
$page_scripts = str_replace('__CHART_DATA__', json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), $page_scripts);
include __DIR__ . '/includes/footer.php';
