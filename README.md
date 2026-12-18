# Clothing Store Management System (Core PHP + MySQL)

A professional, secure, responsive management system for a real clothing retail shop —
built with **Core PHP 8.2+, MySQL 8+, Bootstrap 5, vanilla JavaScript (Fetch API),
Chart.js and PDO**. No frameworks, no build tools. Runs on XAMPP and any Apache/cPanel
shared host.

> **Status: COMPLETE — all 7 phases built, integrated and tested.**
> The full workflow (category → product with variants → supplier → purchase → sale →
> return/exchange → stock adjustment → daily closing with physical count → reports,
> P&L, CSV export, backup, RBAC) is implemented and verified by an automated
> end-to-end test suite (45/45 checks passing) plus the Phase 1 security suite.

---

## 0. Completed feature list

**Products (Phase 2)**
- Category CRUD (delete blocked while products exist; deactivate instead)
- Product add/edit with unique product code, category, default cost/price, min-stock alert
- Size × colour variant builder with auto-generated SKUs (e.g. `TSH-CLSC-M-BLACK`)
- Per-variant stock, avg cost, sell price, alert level; product search + filters + pagination
- Variant add/edit modal (stock itself is never hand-edited — see below)

**Purchases (Phase 3)**
- Supplier CRUD with purchase history totals
- Multi-line purchase entry with AJAX variant search, discount, paid amount, payment status
- One transaction: header + items + stock increase + weighted-average cost update + ledger
- Duplicate supplier invoice rejected; purchase cancellation reverses stock via ledger

**Sales (Phase 4)**
- POS-style sale entry: AJAX variant search with live stock/price hints, line discounts, invoice discount, payment method (cash/card/mobile banking), walk-in or known customer
- Server-side stock re-validation per line — overselling impossible
- Unique invoice numbers (`INV-YYYYMMDD-0001`), printable invoice/receipt
- Sales history with filters; manager-only cancellation restores stock via ledger
- Returns & exchanges against a sale: partial returns, resalable vs damaged condition, exchange-item stock check, signed refund (difference collected at counter), complete return history

**Inventory (Phase 5)**
- Current Stock (formula visible), Low Stock Alerts, Stock Movement Ledger (full audit trail, filterable)
- Stock adjustments with **mandatory reason** → `stock_adjustments` + ledger + audit log
- Inventory Valuation (avg cost value vs retail value)

**Daily Closing (Phase 6)**
- Per-variant count sheet: Opening / Purchases / Sales / Returns / Adjustments / Expected (all derived from the ledger)
- Physical count entry with live difference calculation
- Differences may be posted as adjustments — each requires a reason; unadjusted differences stay recorded
- Closing is one-time per date (unique key), printable closing report with signature lines, closing history

**Reports, Security & Optimization (Phase 7)**
- Daily sales, Monthly sales (+best sellers), Purchase report, Product-wise sales, Variant-wise stock, Profit & Loss (weighted-average cost basis, exchange-aware)
- CSV export on every report, print view for reports/invoices/closing
- User management (create/edit, role change, password reset, activate/deactivate), role permission matrix, live audit-log viewer
- Store information & system settings (document prefixes, thresholds)
- Pure-PHP database backup (works on shared hosting without `exec`), server-side backup archive

---

## 1. Requirements

| Requirement | Minimum |
|---|---|
| PHP | 8.1 or newer (8.2+ recommended) with `pdo_mysql`, `mbstring`, `json` |
| MySQL / MariaDB | MySQL 8+ or MariaDB 10.6+ |
| Web server | Apache (mod_rewrite optional) or any PHP-capable server |
| Browser | Any modern browser |

## 2. Project structure

```
clothing-store/
├── assets/
│   ├── css/style.css        # custom retail-admin theme
│   └── js/app.js            # shared JS helpers (AJAX POST + CSRF, flash auto-dismiss)
├── config/
│   ├── app.php              # app constants, security headers, hardened session config
│   ├── database.php         # PDO connection factory (reads db_config.php)
│   ├── db_config.php        # (created by installer — contains DB credentials)
│   └── installed.lock       # (created by installer — disables install.php)
├── database/
│   └── schema.sql           # full normalized schema, 20 tables, InnoDB, FKs, indexes
├── includes/
│   ├── auth.php             # session guard, RBAC, login-attempt protection, login/logout
│   ├── functions.php        # helpers: escaping, CSRF, flash, settings, audit log, numbering
│   ├── header.php / sidebar.php / footer.php   # app shell
├── modules/
│   ├── products/    # categories, product list/form, variants
│   ├── purchase/    # suppliers, new purchase, history, invoice view
│   ├── sales/       # new sale (POS), history, view, printable invoice, returns/exchange
│   ├── inventory/   # current stock, low stock, adjustments, ledger, valuation
│   ├── daily-closing/ # count sheet + printable closing report
│   ├── reports/     # daily/monthly/purchase/product/stock/P&L (+ CSV)
│   ├── users/       # user list/form, role matrix, audit log viewer
│   └── settings/    # store info, system settings, database backup
├── uploads/                 # user uploads (empty, writable)
├── index.php                # dashboard (live statistics + Chart.js)
├── login.php                # secure login
├── logout.php               # session destroy
├── install.php              # one-time secure installation wizard
├── .htaccess                # hardening: no directory listing, config/includes/database blocked
└── .gitignore               # keeps secrets out of version control
```

## 3. Database design (schema.sql)

20 InnoDB tables with primary keys, foreign keys and appropriate indexes:

`roles`, `users`, `login_attempts`, `categories`, `suppliers`, `customers`,
`products`, `product_variants`, `purchases`, `purchase_items`, `sales`, `sale_items`,
`returns`, `return_items`, `stock_movements`, `stock_adjustments`, `daily_closings`,
`daily_closing_items`, `settings`, `audit_logs`.

Key design decisions:

- **Stock is tracked per variant** (size / colour) in `product_variants.current_stock`.
- **`stock_movements` is the ledger** — every inventory change writes one row with a signed
  `qty_change` and the resulting `stock_after`. A unique key
  (`movement_type, reference_table, reference_id, variant_id`) makes **duplicate stock
  updates impossible** at the database level.
- Financial columns are `DECIMAL(12,2)`; unit costs are `DECIMAL(12,4)` so the
  **weighted average cost** (`product_variants.avg_cost_price`) stays exact for profit reports.
- `sale_items.cost_of_goods` snapshots the cost basis at sale time, so later cost changes
  never distort historical profit.
- No completed transaction can be deleted — cancellations/reversals are status flags and
  counter-movements (enforced from Phase 2 onward in application logic).
- `settings` and the three roles are seeded as **system data** (not dummy business data).

## 4. Security architecture

| Control | Implementation |
|---|---|
| Password storage | `password_hash()` (bcrypt) / `password_verify()` — never plaintext |
| SQL injection | PDO native prepared statements (`ATTR_EMULATE_PREPARES = false`) everywhere |
| XSS | All output escaped through `e()` (`htmlspecialchars`, ENT_QUOTES) |
| CSRF | Per-session token, `csrf_field()` on every form, `csrf_verify()`/`post_guard()` on every POST |
| Session fixation | `session_regenerate_id(true)` on login + every 15 minutes |
| Session cookies | `HttpOnly`, `SameSite=Lax`, `Secure` when on HTTPS, strict mode |
| Brute force | Max 5 failed attempts per username+IP per 15 min (`login_attempts` table) |
| Idle timeout | Auto-logout after 30 minutes |
| RBAC | `require_login()`, `require_role([...])` — admin / manager / staff |
| Audit trail | `audit_logs` records logins, logouts and (in later phases) every critical action |
| Headers | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `X-XSS-Protection` |
| Secrets | `config/db_config.php` denied via `.htaccess` and git-ignored |
| User enumeration | Failed logins return one generic message; dummy-hash verify keeps timing constant |

## 5. Installation — XAMPP

1. Copy the `clothing-store` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from the XAMPP control panel.
3. (Optional) create a database first in phpMyAdmin, e.g. `clothing_store` —
   otherwise the installer creates it for you (root has the rights).
4. Open <http://localhost/clothing-store/install.php>.
5. All requirement checks must show **Pass**. Fill in:
   - DB host `localhost`, port `3306`, database name, username (`root`), password (usually empty on XAMPP);
   - the **first admin account** (username, full name, email, password ≥ 8 chars).
6. Click **Install Now**. The wizard loads `database/schema.sql`, writes
   `config/db_config.php` and creates the admin account with a hashed password.
7. Log in at <http://localhost/clothing-store/login.php>.
8. **Delete `install.php`** (the installer offers a one-click "Remove install.php" button).

## 6. Installation — cPanel / shared hosting

1. Upload the project (File Manager or FTP) — for a primary domain place the contents
   in `public_html/`; for an add-on/sub-domain use its own folder.
2. In cPanel open **MySQL Databases** and:
   - create a database (e.g. `cpaneluser_clothing`),
   - create a user with a strong password,
   - add the user to the database with **ALL PRIVILEGES**.
   *(Shared-host users normally cannot create databases from PHP, so create it here first.)*
3. Visit <https://your-domain/clothing-store/install.php>.
4. Enter the host (`localhost` on most hosts), the full DB name, username and password
   from step 2, then create the first admin account.
5. **Delete `install.php`** from the server after installation.
6. HTTPS recommended — the session cookie automatically gains the `Secure` flag.

## 7. Default roles

| Role | Access |
|---|---|
| **Admin** | Everything: settings, user management, backup, all modules |
| **Manager** | Inventory, purchases, sales, daily closing, reports |
| **Sales Staff** | Create sales, view permitted product information |

Additional users are added in **User Management** from Phase 2 onward; the first admin is
created only by the installer.

## 8. Development roadmap

| Phase | Scope | Status |
|---|---|---|
| 1 | DB architecture, structure, installer, login, RBAC, dashboard | ✅ |
| 2 | Categories, products, variants, product search | ✅ |
| 3 | Suppliers, purchase entry, purchase history, stock increase | ✅ |
| 4 | Sales entry, printable invoice, returns / exchange | ✅ |
| 5 | Inventory ledger, adjustments, low-stock alerts, valuation | ✅ |
| 6 | Daily closing, physical stock count, difference report | ✅ |
| 7 | Reports, P&L, CSV, printing, backup, users, security | ✅ |

**Testing:** `scripts/test_phase1.sh` (installer / login / CSRF / lockout regression)
and `scripts/test_e2e.sh` (45-check full workflow: create → purchase → sell → return →
exchange → adjust → close with discrepancy → reports → P&L hand-verification → RBAC →
backup → security) both pass against a real MariaDB 10.11 server.
