# WPDM Premium Packages - Improvement Plan

**Version:** 6.2.0 → 7.0.0
**Created:** 2026-01-15
**Last Updated:** 2026-02-20
**Status:** Phase 4 Complete, Phase 4.6 Frontend Dashboard Redesign In Progress

---

## Executive Summary

This document outlines a phased approach to modernize and optimize the WPDM Premium Packages plugin. The goal is to improve security, performance, and maintainability while ensuring backward compatibility for existing customers.

---

## Phase 1: Critical Security Fixes (URGENT)
**Timeline:** 1-2 weeks
**Priority:** CRITICAL
**Release:** v6.2.1 (Patch)

### 1.1 SQL Injection Vulnerabilities

**Files to Fix:**
| File | Vulnerable Lines | Fix Type |
|------|-----------------|----------|
| `includes/libs/Order.php` | 221, 750, 792, 837, 994, 1019, 1024, 1030, 1047, 1074 | Use `$wpdb->prepare()` |
| `includes/libs/CouponCodes.php` | 26, 33, 76, 148, 169 | Use `$wpdb->prepare()` |
| `includes/libs/CustomActions.php` | 408, 417, 610 | Use `$wpdb->prepare()` |
| `includes/libs/AbandonedOrderRecovery.php` | 142 | Use `$wpdb->prepare()` |
| `includes/libs/LicenseManager.php` | Multiple | Use `$wpdb->prepare()` |
| `includes/libs/Withdraws.php` | Multiple | Use `$wpdb->prepare()` |

**Pattern to Apply:**
```php
// BEFORE (Vulnerable)
$wpdb->get_results("SELECT * FROM {$wpdb->prefix}ahm_orders WHERE uid='$user_id'");

// AFTER (Secure)
$wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}ahm_orders WHERE uid = %d",
    $user_id
));
```

### 1.2 Missing Nonce Verification

**AJAX Actions Requiring Nonces:**
```php
// CustomActions.php - Add nonce checks to:
- wpdmpp_admin_cart_html
- wpdmpp_empty_cart
- wpdmpp_change_transection_id
- wpdmpp_update_order_payment_status
- wpdmpp_admin_order_actions
- wpdmpp_delete_order
- wpdmpp_send_order_note
- wpdmpp_add_refund
- wpdmpp_toggle_auto_renew
- wpdmpp_toggle_manual_renew
```

**Implementation Pattern:**
```php
function emptyCart() {
    check_ajax_referer('wpdmpp_cart_action', '_wpnonce');
    if (!current_user_can(WPDMPP_ADMIN_CAP)) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
    }
    // ... process
}
```

### 1.3 Missing Capability Checks

**Operations Requiring Capability Checks:**
- All admin AJAX handlers
- Order status updates
- Refund processing
- License management
- Coupon CRUD operations
- Payout processing

### 1.4 XSS Prevention

**Files Requiring Output Escaping:**
| File | Issue | Fix |
|------|-------|-----|
| `includes/libs/CouponCodes.php` | Line 184-196, onclick handler | `esc_js()`, `esc_attr()` |
| `includes/libs/CustomColumns.php` | Line 33, 37, 41 | `esc_html()`, `esc_attr()` |
| `includes/menus/templates/*.php` | Various outputs | Audit all echo/<?= statements |
| `templates/**/*.php` | User data display | `esc_html()` for all dynamic content |

---

## Phase 2: Database Optimization
**Timeline:** 1 week
**Priority:** HIGH
**Release:** v6.3.0

### 2.1 Add Missing Indexes

**Create migration file:** `includes/libs/migrations/add-indexes.php`

```php
class AddIndexesMigration {
    private $indexes = [
        'ahm_orders' => [
            'idx_uid' => 'uid',
            'idx_order_status' => 'order_status',
            'idx_payment_status' => 'payment_status',
            'idx_date' => 'date',
            'idx_date_status' => '(date, order_status)',
            'idx_trans_id' => 'trans_id(50)',
        ],
        'ahm_order_items' => [
            'idx_oid' => 'oid(50)',
            'idx_pid' => 'pid',
            'idx_sid' => 'sid',
            'idx_date' => 'date',
        ],
        'ahm_coupons' => [
            'idx_auto_apply' => 'auto_apply',
            'idx_expire_date' => 'expire_date',
        ],
        'ahm_licenses' => [
            'idx_oid' => 'oid(50)',
            'idx_pid' => 'pid',
            'idx_licenseno' => 'licenseno(50)',
            'idx_status' => 'status',
        ],
        'ahm_withdraws' => [
            'idx_uid' => 'uid',
            'idx_status' => 'status',
        ],
        'ahm_acr_emails' => [
            'idx_order_id' => 'order_id(50)',
            'idx_stage' => 'stage',
            'idx_sent' => 'sent',
        ],
    ];

    public function run() {
        global $wpdb;
        foreach ($this->indexes as $table => $indexes) {
            foreach ($indexes as $name => $column) {
                $this->addIndexIfNotExists($table, $name, $column);
            }
        }
    }

    private function addIndexIfNotExists($table, $name, $column) {
        global $wpdb;
        $table_name = $wpdb->prefix . $table;

        $index_exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = %s AND table_name = %s AND index_name = %s",
            DB_NAME, $table_name, $name
        ));

        if (!$index_exists) {
            $wpdb->query("ALTER TABLE {$table_name} ADD INDEX {$name} ({$column})");
        }
    }
}
```

### 2.2 Optimize Heavy Queries

**File:** `includes/libs/AbandonedOrderRecovery.php`

```php
// BEFORE: Loads all abandoned orders
$abandoned_orders = $wpdb->get_results(
    "SELECT * FROM {$wpdb->prefix}ahm_orders WHERE date >= {$date} AND order_status = 'Processing'"
);

// AFTER: Paginated with specific columns
private function processAbandonedOrders($date) {
    global $wpdb;
    $batch_size = 100;
    $offset = 0;

    do {
        $orders = $wpdb->get_results($wpdb->prepare(
            "SELECT order_id, uid, billing_info, date
             FROM {$wpdb->prefix}ahm_orders
             WHERE date >= %d AND order_status = 'Processing'
             LIMIT %d OFFSET %d",
            $date, $batch_size, $offset
        ));

        if (empty($orders)) break;

        $this->processBatch($orders);
        $offset += $batch_size;

    } while (count($orders) === $batch_size);
}
```

---

## Phase 3: Performance Optimization
**Timeline:** 2 weeks
**Priority:** HIGH
**Release:** v6.4.0

### 3.1 Fix N+1 Query Problems

**File:** `includes/libs/Order.php` - `complete_order()` method

```php
// Create new helper method
private static function primeOrderCaches($items) {
    if (empty($items)) return;

    // Collect all product IDs
    $product_ids = array_unique(array_filter(
        array_column($items, 'pid'),
        function($pid) { return is_numeric($pid); }
    ));

    if (empty($product_ids)) return;

    // Prime post cache (1 query instead of N)
    _prime_post_caches($product_ids, true, true);

    // Get all author IDs
    $posts = get_posts([
        'post__in' => $product_ids,
        'post_type' => 'wpdmpro',
        'posts_per_page' => -1,
        'fields' => 'ids',
    ]);

    $author_ids = [];
    foreach ($product_ids as $pid) {
        $post = get_post($pid);
        if ($post) {
            $author_ids[] = $post->post_author;
        }
    }

    // Prime user cache (1 query instead of N)
    if (!empty($author_ids)) {
        cache_users(array_unique($author_ids));
    }
}

// Use in complete_order()
static function complete_order($id, $email_notify = true, $payment_method = null) {
    $items = self::getOrderItems($id);

    // Prime caches BEFORE the loop
    self::primeOrderCaches($items);

    // Now loop without additional queries
    foreach ($items as $item) {
        $product = get_post($item['pid']); // No DB hit - cached
        // ...
    }
}
```

### 3.2 Implement Transient Caching

**File:** `includes/libs/DashboardWidgets.php`

```php
class DashboardWidgets {

    const CACHE_GROUP = 'wpdmpp_dashboard';
    const CACHE_EXPIRY = 30 * MINUTE_IN_SECONDS;

    function loadSalesOverview() {
        $user_id = get_current_user_id();
        $cache_key = 'sales_overview_' . $user_id;

        $cached = get_transient($cache_key);
        if ($cached !== false) {
            echo $cached;
            wp_die();
        }

        ob_start();
        include WPDMPP_TPL_DIR . 'dashboard-widgets/sales-overview.php';
        $output = ob_get_clean();

        set_transient($cache_key, $output, self::CACHE_EXPIRY);
        echo $output;
        wp_die();
    }

    // Invalidate cache when order changes
    static function invalidateCache($order_id = null) {
        global $wpdb;

        if ($order_id) {
            $order = $wpdb->get_row($wpdb->prepare(
                "SELECT uid FROM {$wpdb->prefix}ahm_orders WHERE order_id = %s",
                $order_id
            ));
            if ($order && $order->uid) {
                delete_transient('sales_overview_' . $order->uid);
            }
        }

        // Clear admin dashboard cache
        delete_transient('sales_overview_0');
        delete_transient('wpdmpp_latest_orders');
        delete_transient('wpdmpp_recent_sales');
        delete_transient('wpdmpp_top_sales');
    }
}

// Hook into order updates
add_action('wpdmpp_order_completed', ['DashboardWidgets', 'invalidateCache']);
add_action('wpdmpp_order_updated', ['DashboardWidgets', 'invalidateCache']);
```

### 3.3 Optimize Product Sales Query

**File:** `includes/menus/templates/product-sales-overview.php`

```php
// BEFORE: Multiple queries
$today = wpdmpp_total_sales($uid, $pid, $today_start, $today_end);
$yesterday = wpdmpp_total_sales($uid, $pid, $yesterday_start, $yesterday_end);
$this_week = wpdmpp_total_sales($uid, $pid, $week_start, $week_end);
// ... 7 separate queries

// AFTER: Single optimized query
function getProductSalesData($pid, $uid = 0) {
    global $wpdb;

    $today_start = strtotime('today');
    $yesterday_start = strtotime('yesterday');
    $week_start = strtotime('monday this week');
    $month_start = strtotime('first day of this month');
    $year_start = strtotime('first day of january');
    $now = time();

    return $wpdb->get_row($wpdb->prepare("
        SELECT
            SUM(CASE WHEN o.date >= %d THEN oi.price * oi.quantity ELSE 0 END) as today_sales,
            SUM(CASE WHEN o.date >= %d AND o.date < %d THEN oi.price * oi.quantity ELSE 0 END) as yesterday_sales,
            SUM(CASE WHEN o.date >= %d THEN oi.price * oi.quantity ELSE 0 END) as week_sales,
            SUM(CASE WHEN o.date >= %d THEN oi.price * oi.quantity ELSE 0 END) as month_sales,
            SUM(CASE WHEN o.date >= %d THEN oi.price * oi.quantity ELSE 0 END) as year_sales,
            SUM(oi.price * oi.quantity) as total_sales,
            COUNT(DISTINCT o.order_id) as order_count
        FROM {$wpdb->prefix}ahm_orders o
        INNER JOIN {$wpdb->prefix}ahm_order_items oi ON oi.oid = o.order_id
        WHERE oi.pid = %d
        AND o.payment_status IN ('Completed', 'Expired')
    ", $today_start, $yesterday_start, $today_start, $week_start, $month_start, $year_start, $pid));
}
```

---

## Phase 4: Code Architecture Refactoring
**Timeline:** 3-4 weeks
**Priority:** MEDIUM
**Release:** v7.0.0
**Status:** 🔄 In Progress (Core + Admin modules + GatewayFormBuilder + Legacy cleanup ~85%)

### 4.1 New Directory Structure ✅ IMPLEMENTED

```
/wpdm-premium-packages/
├── src/                          # New PSR-4 autoloaded source ✅
│   ├── autoload.php             # PSR-4 Autoloader ✅
│   ├── Core/
│   │   ├── Plugin.php           # Main plugin class ✅
│   │   └── Container.php        # Dependency injection ✅
│   │
│   ├── Api/
│   │   ├── RestApi.php          # REST API registration ✅
│   │   └── Endpoints/
│   │       └── CheckoutEndpoint.php  # Checkout + PayPal endpoints ✅
│   │
│   ├── Payment/
│   │   ├── PaymentGatewayInterface.php  # Gateway contract ✅
│   │   ├── AbstractGateway.php          # Base gateway class ✅
│   │   ├── GatewayFormBuilder.php       # Form builder trait ✅ (Jan 18, 2026) - Radio button status field
│   │   ├── PaymentService.php           # Payment orchestration ✅
│   │   └── Gateways/
│   │       ├── PayPalGateway.php        # PayPal Smart Buttons ✅ (uses FormBuilder)
│   │       ├── CashGateway.php          # Cash payment ✅ (uses FormBuilder)
│   │       ├── ChequeGateway.php        # Cheque payment ✅ (uses FormBuilder)
│   │       └── TestPayGateway.php       # Test gateway ✅ (uses FormBuilder)
│   │
│   ├── Cart/                     # ✅ IMPLEMENTED (Jan 2026)
│   │   ├── CartItem.php         # Value object for cart items
│   │   ├── Cart.php             # Cart collection class
│   │   ├── CartStorageInterface.php  # Storage abstraction
│   │   ├── CartService.php      # Main cart orchestration
│   │   └── Storage/
│   │       └── OptionsStorage.php  # WordPress options storage
│   │
│   ├── Order/                    # ✅ IMPLEMENTED (Jan 2026)
│   │   ├── OrderItem.php        # Value object for order items
│   │   ├── Order.php            # Order entity class
│   │   ├── OrderRepositoryInterface.php  # Repository contract
│   │   ├── OrderService.php     # Main order orchestration
│   │   └── Repository/
│   │       └── DatabaseRepository.php  # Database storage
│   │
│   ├── Coupon/                   # ✅ IMPLEMENTED (Jan 2026)
│   │   ├── Coupon.php           # Coupon entity class
│   │   ├── CouponRepositoryInterface.php  # Repository contract
│   │   ├── CouponService.php    # Main coupon orchestration
│   │   └── Repository/
│   │       └── DatabaseRepository.php  # Database storage
│   │
│   ├── License/                  # ✅ IMPLEMENTED (Jan 2026)
│   │   ├── License.php          # License entity class
│   │   ├── LicenseRepositoryInterface.php  # Repository contract
│   │   ├── LicenseService.php   # Main license orchestration
│   │   └── Repository/
│   │       └── DatabaseRepository.php  # Database storage
│   │
│   ├── Product/                  # ✅ IMPLEMENTED (Jan 2026)
│   │   ├── Product.php          # Product entity class
│   │   ├── ProductRepositoryInterface.php  # Repository contract
│   │   ├── ProductService.php   # Main product orchestration
│   │   └── Repository/
│   │       └── MetaRepository.php  # Post meta storage
│   │
│   ├── Customer/                 # ✅ IMPLEMENTED (Jan 2026)
│   │   ├── Customer.php         # Customer entity class
│   │   ├── CustomerRepositoryInterface.php  # Repository contract
│   │   ├── CustomerService.php  # Main customer orchestration
│   │   └── Repository/
│   │       └── DatabaseRepository.php  # WordPress user storage
│   │
│   ├── Invoice/                  # ✅ IMPLEMENTED (Jan 2026)
│   │   ├── Invoice.php          # Invoice entity class
│   │   ├── InvoiceRepositoryInterface.php  # Repository contract
│   │   ├── InvoiceService.php   # Main invoice orchestration
│   │   └── Repository/
│   │       └── DatabaseRepository.php  # Database storage
│   │
│   ├── Admin/                    # ✅ FULLY IMPLEMENTED (Jan-Feb 2026)
│   │   ├── Dashboard/           # Dashboard widgets (standalone, no legacy bridge needed)
│   │   │   ├── WidgetInterface.php      # Widget contract
│   │   │   ├── AbstractWidget.php       # Base widget class
│   │   │   ├── DashboardService.php     # Widget orchestration
│   │   │   └── Widgets/                 # Individual widgets
│   │   ├── Order/               # Order admin AJAX handlers ✅ (Feb 2026)
│   │   │   ├── OrderAdminService.php    # 15 AJAX handlers (order CRUD, status, notes, refunds)
│   │   │   └── views/                   # Order admin templates
│   │   ├── Payout/              # Payout admin AJAX handlers ✅ (Feb 2026)
│   │   │   ├── PayoutAdminService.php   # 2 AJAX handlers (payout status, settings)
│   │   │   └── views/                   # Payout admin templates
│   │   ├── Customer/            # Customer admin AJAX handlers ✅ (Feb 2026)
│   │   │   ├── CustomerAdminService.php # 1 AJAX handler (recalculate value)
│   │   │   └── views/                   # Customer admin templates
│   │   ├── Log/                 # Log admin AJAX handlers ✅ (Feb 2026) — NEW
│   │   │   └── LogAdminService.php      # 3 AJAX handlers (clear, view, download)
│   │   ├── Metabox/             # Package edit metaboxes
│   │   │   └── MetaboxService.php       # Metabox orchestration
│   │   └── Settings/            # Settings management
│   │       └── SettingsService.php      # Settings orchestration
│   │
│   └── Frontend/                 # 📋 Planned
│
├── includes/                     # Legacy bridge classes delegate to new services
│   └── libs/                    # Bridge classes (Payment.php, Order.php, etc.)
│
├── trash/                        # Archived replaced files (Feb 2026)
│   ├── CheckoutAPI.php          # Replaced by Plugin::init()
│   ├── MiniCartAPI.php          # Routes migrated to MiniCartService
│   ├── SellerDashboard.php      # Replaced by ShortcodeService
│   ├── CustomActions.php        # Replaced by domain admin services (Feb 2026)
│   ├── payout-methods/          # Replaced by PayoutService
│   └── payment-methods-*/       # Replaced by PaymentService gateways
│
├── templates/
│   └── checkout-modern/         # Modern checkout templates ✅
│       └── checkout.php         # Single-page AJAX checkout ✅
│
├── assets/
│   └── js/
│       └── checkout-modern.js   # PayPal Smart Buttons JS ✅
│
└── wpdm-premium-packages.php    # Entry point
```

### 4.2 Service Container Implementation ✅ IMPLEMENTED

**File:** `src/Core/Container.php` - Created and working

```php
<?php
namespace WPDMPP\Core;

class Container {
    private array $bindings = [];
    private array $instances = [];

    public function singleton(string $abstract, callable $factory): void {
        $this->bindings[$abstract] = ['factory' => $factory, 'shared' => true];
    }

    public function bind(string $abstract, callable $factory): void {
        $this->bindings[$abstract] = ['factory' => $factory, 'shared' => false];
    }

    public function get(string $abstract): mixed {
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        if (!isset($this->bindings[$abstract])) {
            throw new \Exception("No binding found for {$abstract}");
        }

        $binding = $this->bindings[$abstract];
        $instance = $binding['factory']($this);

        if ($binding['shared']) {
            $this->instances[$abstract] = $instance;
        }

        return $instance;
    }
}
```

### 4.3 Repository Pattern for Database Operations

**File:** `src/Order/OrderRepository.php`

```php
<?php
namespace WPDMPP\Order;

class OrderRepository {
    private \wpdb $db;
    private string $table;
    private string $items_table;

    public function __construct() {
        global $wpdb;
        $this->db = $wpdb;
        $this->table = $wpdb->prefix . 'ahm_orders';
        $this->items_table = $wpdb->prefix . 'ahm_order_items';
    }

    public function find(string $id): ?Order {
        $row = $this->db->get_row($this->db->prepare(
            "SELECT * FROM {$this->table} WHERE order_id = %s",
            $id
        ), ARRAY_A);

        return $row ? Order::fromArray($row) : null;
    }

    public function findByUser(int $user_id, array $options = []): array {
        $status = $options['status'] ?? null;
        $limit = $options['limit'] ?? 20;
        $offset = $options['offset'] ?? 0;

        $where = ['uid = %d'];
        $params = [$user_id];

        if ($status) {
            $where[] = 'payment_status = %s';
            $params[] = $status;
        }

        $params[] = $limit;
        $params[] = $offset;

        $sql = "SELECT * FROM {$this->table}
                WHERE " . implode(' AND ', $where) . "
                ORDER BY date DESC
                LIMIT %d OFFSET %d";

        $rows = $this->db->get_results(
            $this->db->prepare($sql, ...$params),
            ARRAY_A
        );

        return array_map([Order::class, 'fromArray'], $rows);
    }

    public function save(Order $order): bool {
        $data = $order->toArray();

        if ($this->find($order->getId())) {
            return $this->db->update(
                $this->table,
                $data,
                ['order_id' => $order->getId()]
            ) !== false;
        }

        return $this->db->insert($this->table, $data) !== false;
    }

    public function delete(string $id): bool {
        $this->db->delete($this->items_table, ['oid' => $id]);
        return $this->db->delete($this->table, ['order_id' => $id]) !== false;
    }

    public function getItems(string $order_id): array {
        $rows = $this->db->get_results($this->db->prepare(
            "SELECT * FROM {$this->items_table} WHERE oid = %s",
            $order_id
        ), ARRAY_A);

        return array_map([OrderItem::class, 'fromArray'], $rows);
    }
}
```

### 4.4 REST API Implementation ✅ IMPLEMENTED

**File:** `src/Api/RestApi.php` - Created and working

```php
<?php
namespace WPDMPP\Api;

class RestApi {
    const API_NAMESPACE = 'wpdmpp/v1';  // Note: Changed from NAMESPACE (PHP reserved keyword)

    public function register(): void {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void {
        // Cart endpoints
        register_rest_route(self::NAMESPACE, '/cart', [
            [
                'methods' => 'GET',
                'callback' => [$this, 'getCart'],
                'permission_callback' => '__return_true',
            ],
            [
                'methods' => 'POST',
                'callback' => [$this, 'addToCart'],
                'permission_callback' => '__return_true',
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/cart/items/(?P<id>\d+)', [
            [
                'methods' => 'PUT',
                'callback' => [$this, 'updateCartItem'],
                'permission_callback' => '__return_true',
            ],
            [
                'methods' => 'DELETE',
                'callback' => [$this, 'removeCartItem'],
                'permission_callback' => '__return_true',
            ],
        ]);

        // Checkout
        register_rest_route(self::NAMESPACE, '/checkout', [
            'methods' => 'POST',
            'callback' => [$this, 'processCheckout'],
            'permission_callback' => '__return_true',
        ]);

        // Orders (authenticated)
        register_rest_route(self::NAMESPACE, '/orders', [
            'methods' => 'GET',
            'callback' => [$this, 'getOrders'],
            'permission_callback' => [$this, 'checkAuthenticated'],
        ]);

        register_rest_route(self::NAMESPACE, '/orders/(?P<id>[a-zA-Z0-9_-]+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getOrder'],
            'permission_callback' => [$this, 'checkOrderAccess'],
        ]);

        // Admin endpoints
        register_rest_route(self::NAMESPACE, '/admin/orders', [
            'methods' => 'GET',
            'callback' => [$this, 'adminGetOrders'],
            'permission_callback' => [$this, 'checkAdminCap'],
        ]);

        register_rest_route(self::NAMESPACE, '/admin/orders/(?P<id>[a-zA-Z0-9_-]+)/status', [
            'methods' => 'PUT',
            'callback' => [$this, 'updateOrderStatus'],
            'permission_callback' => [$this, 'checkAdminCap'],
        ]);

        // Dashboard stats
        register_rest_route(self::NAMESPACE, '/admin/stats', [
            'methods' => 'GET',
            'callback' => [$this, 'getDashboardStats'],
            'permission_callback' => [$this, 'checkAdminCap'],
        ]);
    }

    public function checkAuthenticated(): bool {
        return is_user_logged_in();
    }

    public function checkAdminCap(): bool {
        return current_user_can(WPDMPP_ADMIN_CAP);
    }

    public function checkOrderAccess(\WP_REST_Request $request): bool {
        if (current_user_can(WPDMPP_ADMIN_CAP)) {
            return true;
        }

        $order_id = $request->get_param('id');
        $order = wpdmpp_get_order($order_id);

        return $order && $order->uid === get_current_user_id();
    }
}
```

### 4.5 Legacy Code Cleanup ✅ MOSTLY COMPLETE (Feb 2026)

**Dead code removed:**
- [x] `includes/menus/templates/note-templates.php` - deleted (hooks were commented out, Vue.js replacement exists)
- [x] Removed dead methods `templatesMenu()` and `noteTemplates()` from `CustomActions.php`
- [x] Removed commented-out hook registrations from `CustomActions.php`
- [x] Deleted 5 dead methods from `CustomActions.php`: `verifyLicense()`, `saveCart()`, `getLicenseDetails()`, `dieJson()`, `getOrder()`
- [x] Removed `wpdmpp_async_request()` dispatcher and `wpdmpp_ajax_payfront()` from main plugin file

**Files moved to `trash/` folder:**
- [x] `CheckoutAPI.php` - `init()` did nothing, fallback never reached
- [x] `MiniCartAPI.php` - REST settings routes migrated to `MiniCartService`
- [x] `SellerDashboard.php` - Empty bridge, not instantiated anywhere
- [x] `payout-methods/PayPal.php` - Fully replaced by `PayoutService`
- [x] `payout-methods/Payoneer.php` - Fully replaced by `PayoutService`
- [x] `CustomActions.php` - All 30 methods distributed to domain admin services (Feb 2026)

**Hook/include updates:**
- [x] `hooks.php` - Updated to use `MiniCartService::getInstance()->getSettings()` instead of `MiniCartAPI::getDefaultSettings()`
- [x] `wpdm-premium-packages.php` - Commented out includes for trashed files
- [x] `wpdm-premium-packages.php` - Removed `wpdmpp_async_request` AJAX hook and dispatcher method
- [x] `wpdm-premium-packages.php` - Removed `wpdmpp_ajax_payfront()` dead method
- [x] `Withdraws.php` - Removed payout method file includes

**Directories cleaned up:**
- [x] `includes/menus/templates/` - Removed (empty after note-templates.php deleted)
- [x] `includes/libs/payout-methods/` - Removed (empty after files moved to trash)

**Legacy payment methods - COMPLETED (February 2026):**
- [x] `payment-methods/Cash/Cash.php` - Moved to trash, replaced by `CashGateway`
- [x] `payment-methods/Cheque/Cheque.php` - Moved to trash, replaced by `ChequeGateway`
- [x] `payment-methods/TestPay/TestPay.php` - Moved to trash, replaced by `TestPayGateway`
- [x] `payment-methods/Paypal/Paypal.php` - Moved to trash, replaced by `PayPalGateway`
- [x] `includes/libs/payment-methods/` directory removed
- All checkout callsites migrated to use `Payment::processCheckout()`, `getCheckoutButton()`, `needsBillingForm()`, `getGatewayCheckoutForm()` which delegate to `PaymentService`.

**CustomActions.php migration - COMPLETED (February 2026):**
- [x] `OrderAdminService` — 15 AJAX handlers (order CRUD, status, notes, refunds, cart HTML)
- [x] `PayoutAdminService` — 2 AJAX handlers (change payout status, save payout settings)
- [x] `CustomerAdminService` — 1 AJAX handler (recalculate customer value)
- [x] `LogAdminService` — 3 AJAX handlers (clear logs, view log, download log) — **new service**
- [x] `Payment.php` — `payNow()` moved here, uses `processCheckout()` / `getCheckoutButton()` bridge methods
- [x] `cart-functions.php` — `buyNowButton()` as standalone function with `wp_ajax_nopriv_` hook
- [x] Fixed 4 broken admin AJAX operations that were routed through whitelist-limited `wpdmpp_async_request` dispatcher
- [x] Updated `view-order.php` — 5 JS AJAX calls changed from `wpdmpp_async_request` to direct action hooks
- [x] Updated `order-notes.php` (admin + frontend) — form action changed to `wpdmpp_add_order_note`
- [x] All new services registered in `Plugin.php::initAdminServices()` via `register()` pattern

### 4.6 Frontend Dashboard Redesign ✅ IN PROGRESS (Feb 2026)

**Goal:** Modernize the customer-facing order management pages with a clean, icon-driven design using BEM CSS naming, inline SVG icons, and CSS custom properties with dark mode support.

**New files created:**

| File | Lines | Purpose |
|------|-------|---------|
| `src/UI/Icons.php` | 227 | Centralized Lucide SVG icon helper (`\WPDMPP\UI\Icons::get()`) |
| `assets/css/wpdmpp-dashboard.css` | 1244 | Combined stylesheet for orders list + order details pages |

**Templates redesigned:**

| Template | Lines | Key Changes |
|----------|-------|-------------|
| `templates/partials/user-orders-list.php` | 342 | Card-based order list with filter tabs, status badges, BEM naming (`wpdmpp-ol__*`) |
| `templates/partials/user-order-details.php` | 653 | 3 summary cards with colored icon circles, integrated financial totals, 3-card subscription grid, BEM naming (`wpdmpp-od__*`) |

**UI Icon System (`src/UI/Icons.php`):**
- Namespace: `WPDMPP\UI`
- 50+ Lucide SVG icons (trash, edit, search, check, calendar, credit-card, download, etc.)
- Usage: `\WPDMPP\UI\Icons::get('calendar', 18)` → returns inline SVG string
- Configurable: size, stroke width, CSS class
- No external icon library dependency (no Font Awesome needed on frontend)

**CSS Architecture (`assets/css/wpdmpp-dashboard.css`):**
- CSS custom properties with WPDM global variable fallbacks:
  ```css
  --o-primary: var(--color-primary, #6366f1);
  --o-success: var(--color-success, #10b981);
  --o-warning: #f59e0b;
  --o-danger: #ef4444;
  ```
- Dark mode via `.wpdmpp-dark` class + `prefers-color-scheme: dark` media query
- BEM naming for both pages: `.wpdmpp-ol__*` (orders list) and `.wpdmpp-od__*` (order details)
- Responsive breakpoints at 640px and 480px
- Enqueued at `wpdm-premium-packages.php:467`

**Order Details Design Decisions:**
- 3 summary cards (not 4) — Total moved into financial totals section
- Icon circles with status-aware colors: green=completed, yellow=processing, blue=expired, red=cancelled/refunded
- Financial totals integrated at bottom of items table (not floating separate box)
- Coupon discount and tax rows only shown when value > 0
- Subscription section: 3 equal cards in grid + action button below (not inline with data)

---

## Phase 5: New Features & Enhancements
**Timeline:** Ongoing
**Priority:** LOW
**Release:** v7.x

### 5.1 Inventory Management
- Stock tracking per product
- Low stock notifications
- Backorder support

### 5.2 Advanced Analytics
- Revenue reports by period
- Product performance metrics
- Customer lifetime value
- Conversion tracking

### 5.3 Enhanced Checkout
- One-page checkout
- Express checkout (Apple Pay, Google Pay)
- Guest checkout improvements
- Address autocomplete

### 5.4 Subscription Improvements
- Subscription management UI
- Pause/resume subscriptions
- Upgrade/downgrade paths
- Proration calculations

### 5.5 Multi-Currency
- Real-time exchange rates
- Currency by customer location
- Multiple payment currency support

---

## Testing Strategy

### Unit Tests

```php
// tests/Unit/CartTest.php
class CartTest extends \WP_UnitTestCase {

    public function test_add_item_to_cart() {
        $cart = new Cart();
        $cart->addItem(123, 'standard');

        $this->assertCount(1, $cart->getItems());
    }

    public function test_cart_total_calculation() {
        $cart = new Cart();
        $cart->addItem(123, 'standard'); // Price: $99
        $cart->addItem(456, 'pro');      // Price: $199

        $this->assertEquals(298, $cart->getTotal());
    }

    public function test_coupon_discount_applied() {
        $cart = new Cart();
        $cart->addItem(123, 'standard');
        $cart->applyCoupon('SAVE20'); // 20% off

        $this->assertEquals(79.20, $cart->getTotal());
    }
}
```

### Integration Tests

```php
// tests/Integration/CheckoutTest.php
class CheckoutTest extends \WP_UnitTestCase {

    public function test_complete_checkout_flow() {
        // 1. Add to cart
        $cart = new Cart();
        $cart->addItem(123);

        // 2. Create order
        $order = Order::createFromCart($cart, [
            'email' => 'test@example.com',
            'payment_method' => 'TestPay',
        ]);

        $this->assertEquals('Processing', $order->getStatus());

        // 3. Complete payment
        $order->completePayment('TXN123');

        $this->assertEquals('Completed', $order->getStatus());
    }
}
```

---

## Migration Path

### For Existing Installations

1. **v6.2.1** - Security patches (drop-in, no data changes)
2. **v6.3.0** - Database indexes (automatic migration)
3. **v6.4.0** - Performance improvements (no data changes)
4. **v7.0.0** - New architecture with:
   - Automatic legacy class loading
   - Deprecated function wrappers
   - Database schema unchanged

### Backward Compatibility

```php
// Legacy function wrapper
function wpdmpp_total_sales($uid = 0, $pid = 0, ...$args) {
    _deprecated_function(__FUNCTION__, '7.0.0', 'WPDMPP()->sales->getTotal()');
    return WPDMPP()->sales->getTotal($uid, $pid, ...$args);
}

// Legacy class alias
class_alias(\WPDMPP\Cart\Cart::class, 'WPDMPP\Libs\Cart');
```

---

## Timeline Summary

| Phase | Focus | Version | Duration |
|-------|-------|---------|----------|
| 1 | Security Fixes | 6.2.1 | 1-2 weeks |
| 2 | Database Optimization | 6.3.0 | 1 week |
| 3 | Performance | 6.4.0 | 2 weeks |
| 4 | Architecture Refactor | 7.0.0 | 3-4 weeks |
| 5 | New Features | 7.x | Ongoing |

**Total Estimated Time:** 8-10 weeks for v7.0.0

---

## Resources Required

- **Developer Time:** ~200-250 hours
- **Testing:** ~40 hours (manual + automated)
- **Documentation:** ~20 hours
- **Code Review:** ~20 hours

---

## Success Metrics

1. **Security:** Zero SQL injection/XSS vulnerabilities
2. **Performance:** 50% reduction in database queries
3. **Load Time:** Admin pages load < 1 second
4. **Code Quality:** PHPCS WordPress standard compliance
5. **Test Coverage:** 60%+ unit test coverage on new code
