# WPDM Premium Packages - Development Guide

## Plugin Overview

WordPress Download Manager Premium Packages is the e-commerce add-on for WPDM that enables selling digital products. It provides payment processing, order management, licensing, and subscription features.

**Version:** 7.0.0+
**Text Domain:** `wpdm-premium-packages`
**Admin Capability:** `WPDMPP_ADMIN_CAP`
**Last Updated:** February 20, 2026

---

## Directory Structure

```
/wpdm-premium-packages/
├── src/                              # New PSR-4 Architecture (v7.0.0+)
│   ├── autoload.php                  # PSR-4 Autoloader
│   ├── Core/
│   │   ├── Plugin.php                # Main plugin bootstrap (singleton)
│   │   └── Container.php             # Dependency injection container
│   ├── Api/
│   │   ├── RestApi.php               # REST API registration
│   │   └── Endpoints/
│   │       ├── CheckoutEndpoint.php  # Checkout REST endpoints
│   │       ├── CartEndpoint.php      # Cart REST endpoints
│   │       ├── OrderEndpoint.php     # Order REST endpoints
│   │       ├── CouponEndpoint.php    # Coupon REST endpoints
│   │       ├── LicenseEndpoint.php   # License REST endpoints
│   │       ├── ProductEndpoint.php   # Product pricing REST endpoints
│   │       ├── CustomerEndpoint.php  # Customer REST endpoints
│   │       └── InvoiceEndpoint.php   # Invoice REST endpoints
│   ├── Cart/                         # Cart management (v7.0.0+)
│   │   ├── CartItem.php              # Value object for cart items
│   │   ├── Cart.php                  # Cart collection class
│   │   ├── CartStorageInterface.php  # Storage abstraction
│   │   ├── CartService.php           # Main cart orchestration
│   │   └── Storage/
│   │       └── OptionsStorage.php    # WordPress options storage
│   ├── Order/                        # Order management (v7.0.0+)
│   │   ├── OrderItem.php             # Value object for order items
│   │   ├── Order.php                 # Order entity class
│   │   ├── OrderRepositoryInterface.php  # Repository contract
│   │   ├── OrderService.php          # Main order orchestration
│   │   ├── AbandonedOrderService.php # Abandoned cart recovery
│   │   └── Repository/
│   │       └── DatabaseRepository.php # Database storage implementation
│   ├── Coupon/                       # Coupon management (v7.0.0+)
│   │   ├── Coupon.php                # Coupon entity class
│   │   ├── CouponRepositoryInterface.php  # Repository contract
│   │   ├── CouponService.php         # Main coupon orchestration
│   │   └── Repository/
│   │       └── DatabaseRepository.php # Database storage implementation
│   ├── License/                      # License management (v7.0.0+)
│   │   ├── License.php               # License entity class
│   │   ├── LicenseRepositoryInterface.php  # Repository contract
│   │   ├── LicenseService.php        # Main license orchestration
│   │   └── Repository/
│   │       └── DatabaseRepository.php # Database storage implementation
│   ├── Product/                      # Product pricing (v7.0.0+)
│   │   ├── Product.php               # Product entity class (pricing metadata wrapper)
│   │   ├── ProductRepositoryInterface.php  # Repository contract
│   │   ├── ProductService.php        # Main product orchestration
│   │   └── Repository/
│   │       └── MetaRepository.php    # Post meta storage implementation
│   ├── Customer/                     # Customer management (v7.0.0+)
│   │   ├── Customer.php              # Customer entity class
│   │   ├── CustomerRepositoryInterface.php  # Repository contract
│   │   ├── CustomerService.php       # Main customer orchestration
│   │   └── Repository/
│   │       └── DatabaseRepository.php # WordPress user-based implementation
│   ├── Invoice/                      # Invoice management (v7.0.0+)
│   │   ├── Invoice.php               # Invoice entity class
│   │   ├── InvoiceRepositoryInterface.php  # Repository contract
│   │   ├── InvoiceService.php        # Main invoice orchestration
│   │   └── Repository/
│   │       └── DatabaseRepository.php # Database implementation
│   ├── Admin/                        # Admin functionality (v7.0.0+)
│   │   ├── Dashboard/
│   │   │   ├── WidgetInterface.php       # Widget contract
│   │   │   ├── AbstractWidget.php        # Base widget class
│   │   │   ├── DashboardService.php      # Widget orchestration
│   │   │   └── Widgets/
│   │   │       ├── SalesOverviewWidget.php   # Sales statistics widget
│   │   │       ├── LatestOrdersWidget.php    # Recent orders widget
│   │   │       ├── RecentSalesWidget.php     # Recent item sales widget
│   │   │       └── TopSalesWidget.php        # Top selling products widget
│   │   ├── Order/                        # Order admin AJAX handlers (Feb 2026)
│   │   │   ├── OrderAdminService.php     # 15 AJAX handlers (order CRUD, status, notes, refunds)
│   │   │   ├── OrderNoteTemplateService.php  # Order note template management
│   │   │   └── views/                    # Order admin templates (view-order, order-notes, etc.)
│   │   ├── Payout/                       # Payout admin AJAX handlers (Feb 2026)
│   │   │   ├── PayoutAdminService.php    # 2 AJAX handlers (payout status, settings)
│   │   │   └── views/                    # Payout admin templates
│   │   ├── Customer/                     # Customer admin AJAX handlers (Feb 2026)
│   │   │   ├── CustomerAdminService.php  # 1 AJAX handler (recalculate customer value)
│   │   │   └── views/                    # Customer admin templates
│   │   ├── Log/                          # Log admin AJAX handlers (Feb 2026) — NEW
│   │   │   └── LogAdminService.php       # 3 AJAX handlers (clear, view, download logs)
│   │   ├── Metabox/
│   │   │   └── MetaboxService.php        # Package edit metaboxes
│   │   └── Settings/
│   │       └── SettingsService.php       # Settings tabs and pages
│   └── Payment/
│       ├── PaymentGatewayInterface.php  # Gateway contract
│       ├── AbstractGateway.php          # Base gateway class
│       ├── PaymentService.php           # Payment orchestration
│       └── Gateways/
│           ├── PayPalGateway.php        # PayPal Smart Buttons
│           ├── CashGateway.php          # Cash/offline payment
│           ├── ChequeGateway.php        # Cheque payment
│           └── TestPayGateway.php       # Test/development gateway
│   └── UI/                              # Frontend UI utilities (Feb 2026)
│       └── Icons.php                    # Centralized Lucide SVG icon helper (50+ icons)
│
├── includes/                         # Legacy codebase (with bridge to new)
│   ├── libs/
│   │   ├── Cart.php                  # Shopping cart (bridges to CartService)
│   │   ├── Order.php                 # Order management (bridges to OrderService)
│   │   ├── CouponCodes.php           # Coupon management (bridges to CouponService)
│   │   ├── LicenseManager.php        # License management (bridges to LicenseService)
│   │   ├── Product.php               # Product pricing (bridges to ProductService)
│   │   ├── User.php                  # Customer management (bridges to CustomerService)
│   │   ├── DashboardWidgets.php      # Dashboard widgets (optional legacy bridge)
│   │   ├── Payment.php               # Payment bridge (delegates to PaymentService) + payNow() handler
│   │   ├── Withdraws.php             # Payout bridge (delegates to PayoutService)
│   │   ├── cart-functions.php        # Cart helper functions + buyNowButton (public AJAX)
│   │   └── hooks.php                 # Hook registrations (uses MiniCartService)
│   └── menus/
│       └── templates/                # Admin UI templates
│
├── trash/                            # Archived replaced files (Feb 2026)
│   ├── CheckoutAPI.php               # Replaced by Plugin::init() (no fallback needed)
│   ├── MiniCartAPI.php               # Routes migrated to MiniCartService
│   ├── SellerDashboard.php           # Replaced by ShortcodeService
│   ├── CustomActions.php             # Replaced by domain admin services (Feb 2026)
│   ├── payout-methods/               # Replaced by PayoutService
│   │   ├── PayPal.php
│   │   └── Payoneer.php
│   ├── payment-methods-Cash/         # Replaced by CashGateway
│   ├── payment-methods-Cheque/       # Replaced by ChequeGateway
│   ├── payment-methods-TestPay/      # Replaced by TestPayGateway
│   └── payment-methods-Paypal/       # Replaced by PayPalGateway
│
├── assets/
│   ├── css/
│   │   └── wpdmpp-dashboard.css     # Frontend dashboard styles (orders list + order details)
│   ├── js/
│   └── images/
│
├── templates/
│   ├── partials/
│   │   ├── user-orders-list.php     # Orders list page (redesigned Feb 2026)
│   │   ├── user-order-details.php   # Order details page (redesigned Feb 2026)
│   │   └── order-notes.php          # Order notes partial
│   └── checkout-modern/
│       └── checkout.php             # Single-page AJAX checkout ✅
│
└── wpdm-premium-packages.php         # Main plugin file
```

---

## New Architecture (v7.0.0+)

### PSR-4 Autoloading

All new classes use the `WPDMPP\` namespace and PSR-4 autoloading:

```php
// Namespace: WPDMPP\Payment\Gateways
// File: src/Payment/Gateways/PayPalGateway.php
namespace WPDMPP\Payment\Gateways;
```

### Dependency Injection Container

```php
use WPDMPP\Core\Plugin;

// Get singleton instance
$plugin = Plugin::instance();

// Or use the helper function
$plugin = wpdmpp_plugin();

// Access container
$container = $plugin->container();

// Resolve service by class name
$api = $plugin->get(RestApi::class);

// Check if service is registered
if ($plugin->has(CartService::class)) {
    $cart = $plugin->get(CartService::class);
}
```

### Service Accessors

The Plugin class provides convenient accessor methods for all registered services:

```php
// Get Plugin instance
$plugin = wpdmpp_plugin();

// Access services via accessors
$cart = $plugin->cart();           // CartService
$order = $plugin->order();         // OrderService
$coupon = $plugin->coupon();       // CouponService
$license = $plugin->license();     // LicenseService
$product = $plugin->product();     // ProductService
$customer = $plugin->customer();   // CustomerService
$invoice = $plugin->invoice();     // InvoiceService
$payment = $plugin->payment();     // PaymentService
$dashboard = $plugin->dashboard(); // DashboardService (admin only, returns null on frontend)
$metabox = $plugin->metabox();     // MetaboxService (admin only, returns null on frontend)
$settings = $plugin->settings();   // SettingsService (admin only, returns null on frontend)

// Example usage
$cartTotal = wpdmpp_plugin()->cart()->getTotal();
$order = wpdmpp_plugin()->order()->getOrder('WPDMPP65A4B3C2');
$isValid = wpdmpp_plugin()->coupon()->validateCoupon('SAVE20', $total, $items);
```

### Registered Services

| Service | Class | Description |
|---------|-------|-------------|
| CartService | `WPDMPP\Cart\CartService` | Shopping cart management |
| OrderService | `WPDMPP\Order\OrderService` | Order creation and management |
| AbandonedOrderService | `WPDMPP\Order\AbandonedOrderService` | Abandoned cart recovery |
| CouponService | `WPDMPP\Coupon\CouponService` | Coupon validation and application |
| LicenseService | `WPDMPP\License\LicenseService` | License key management |
| ProductService | `WPDMPP\Product\ProductService` | Product pricing and metadata |
| CustomerService | `WPDMPP\Customer\CustomerService` | Customer profile management |
| InvoiceService | `WPDMPP\Invoice\InvoiceService` | Invoice generation |
| PaymentService | `WPDMPP\Payment\PaymentService` | Payment gateway orchestration |
| DashboardService | `WPDMPP\Admin\Dashboard\DashboardService` | Dashboard widgets (admin only) |
| MetaboxService | `WPDMPP\Admin\Metabox\MetaboxService` | Package edit metaboxes (admin only) |
| SettingsService | `WPDMPP\Admin\Settings\SettingsService` | Settings tabs and pages (admin only) |
| RestApi | `WPDMPP\Api\RestApi` | REST API registration |
| MiniCartService | `WPDMPP\Cart\MiniCart\MiniCartService` | Mini cart widget + REST settings |
| PayoutService | `WPDMPP\Payout\PayoutService` | Seller payout management |
| ShortcodeService | `WPDMPP\Shortcode\ShortcodeService` | Frontend shortcodes |

### REST API Endpoints

**Namespace:** `wpdmpp/v1`

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/checkout` | POST | Create order from cart |
| `/checkout/validate-billing` | POST | Validate billing info |
| `/checkout/payment-methods` | GET | List available payment methods |
| `/checkout/paypal/create` | POST | Create PayPal order |
| `/checkout/paypal/capture` | POST | Capture PayPal payment |

---

## Payment Gateway System

### Creating a New Gateway

```php
namespace WPDMPP\Payment\Gateways;

use WPDMPP\Payment\AbstractGateway;
use WPDMPP\Libs\Order;

class MyGateway extends AbstractGateway {

    protected string $id = 'mygateway';
    protected string $title = 'My Gateway';
    protected string $description = 'Gateway description';
    protected array $supports = ['recurring', 'webhooks'];

    public function isEnabled(): bool {
        return (bool) get_wpdmpp_option('MyGateway/enabled', false);
    }

    public function renderSettings(): string {
        // Return HTML for admin settings form
    }

    public function getCheckoutFields(): string {
        // Return HTML for checkout form fields
    }

    public function processPayment(array $orderData): array {
        // Process payment and return result
        return $this->successResponse('Payment completed', [
            'order_id' => $orderId,
            'redirect' => wpdmpp_orders_page("id={$orderId}"),
        ]);
    }
}
```

### Registering a Gateway

```php
// In your plugin or via filter
add_filter('wpdmpp_payment_gateways', function($gateways) {
    $gateways['mygateway'] = MyGateway::class;
    return $gateways;
});
```

### Using PaymentService

```php
use WPDMPP\Payment\PaymentService;

$paymentService = PaymentService::instance();

// Get all gateways
$gateways = $paymentService->getGateways();

// Get enabled gateways only
$enabled = $paymentService->getGateways(true);

// Get specific gateway
$paypal = $paymentService->getGateway('paypal');

// Process payment
$result = $paymentService->processPayment('paypal', [
    'order_id' => 123,
    'billing' => [...],
]);
```

### GatewayFormBuilder Trait

The `GatewayFormBuilder` trait provides fluent, type-safe methods for rendering payment gateway settings forms with proper escaping.

**Location:** `src/Payment/GatewayFormBuilder.php`

**Usage Example:**

```php
namespace WPDMPP\Payment\Gateways;

use WPDMPP\Payment\AbstractGateway;

class MyGateway extends AbstractGateway {

    protected string $id = 'mygateway';

    public function renderSettings(): string {
        return $this->formStart()
            . $this->selectField(
                'mode',
                __('Gateway Mode', 'wpdm-premium-packages'),
                ['live' => 'Live', 'test' => 'Test Mode']
            )
            . $this->textField(
                'api_key',
                __('API Key', 'wpdm-premium-packages'),
                '',
                __('Enter your API key from the gateway dashboard.', 'wpdm-premium-packages')
            )
            . $this->passwordField(
                'api_secret',
                __('API Secret', 'wpdm-premium-packages')
            )
            . $this->separator()
            . $this->checkboxField(
                'debug',
                __('Enable Debug Mode', 'wpdm-premium-packages'),
                __('Log API requests for troubleshooting.', 'wpdm-premium-packages')
            )
            . $this->formEnd();
    }
}
```

**Available Methods:**

| Method | Description |
|--------|-------------|
| `renderCommonFields()` | Render Enable/Status + Title fields (call this first) |
| `enableField()` | Enable/Status radio button group (Disabled/Enabled/Admin Only) |
| `titleField()` | Gateway title input field |
| `formStart()` | Start form wrapper `<div class="wpdmpp-gateway-settings-form">` |
| `formEnd()` | End form wrapper `</div>` |
| `textField($key, $label, $placeholder, $description)` | Text input |
| `emailField($key, $label, $placeholder, $description)` | Email input |
| `urlField($key, $label, $placeholder, $description)` | URL input |
| `passwordField($key, $label, $description)` | Password input |
| `numberField($key, $label, $min, $max, $description)` | Number input |
| `selectField($key, $label, $options, $description)` | Select dropdown |
| `textareaField($key, $label, $rows, $placeholder, $description)` | Textarea |
| `checkboxField($key, $label, $description)` | Checkbox |
| `readonlyField($label, $value, $description)` | Read-only input (for webhook URLs) |
| `heading($text)` | Section heading `<h4>` |
| `separator()` | Horizontal rule `<hr />` |
| `notice($html)` | Info text (allows HTML) |
| `alert($text, $type)` | Alert box (warning/danger/info/success) |
| `panel($content)` | Panel container |
| `html($html)` | Raw HTML content |

**Field Name Convention:**

Field names are automatically generated as `_wpdmpp_settings[{SettingsKey}][{key}]`:
- `$this->textField('api_key', ...)` → `name="_wpdmpp_settings[Mygateway][api_key]"`

This ensures gateway settings are included in `$_POST['_wpdmpp_settings']` and saved by the existing `ajaxSaveSettings()` handler alongside all other plugin settings.

**Benefits:**
- Type safety with IDE autocompletion
- Consistent escaping (all output properly escaped)
- DRY - no repeated HTML boilerplate
- Maintainable - field rendering in one place
- Fluent API for readable configuration

---

## Database Tables

| Table | Purpose |
|-------|---------|
| `{prefix}ahm_orders` | Purchase orders |
| `{prefix}ahm_order_items` | Order line items |
| `{prefix}ahm_coupons` | Discount codes |
| `{prefix}ahm_withdraws` | Seller payouts |

### Orders Table Schema

```sql
CREATE TABLE {prefix}ahm_orders (
    ID bigint(20) AUTO_INCREMENT,
    order_id varchar(100),
    uid bigint(20),
    total decimal(10,2),
    subtotal decimal(10,2),
    discount decimal(10,2),
    tax decimal(10,2),
    payment_method varchar(50),
    payment_status varchar(50),
    trans_id varchar(255),
    billing_info text,
    date int(11),
    expire_date int(11),
    PRIMARY KEY (ID)
);
```

---

## Helper Functions

### Options

```php
// Get option
get_wpdmpp_option('Paypal/client_id');
get_wpdmpp_option('order_validity_period', 365, 'int');

// Settings array
global $wpdmpp_settings;
```

### Cart

```php
// Access cart
WPDMPP()->cart->addItem($product_id, $license);
WPDMPP()->cart->removeItem($product_id);
WPDMPP()->cart->cartTotal(true, true);  // with discount, with tax
WPDMPP()->cart->clear();
wpdmpp_empty_cart();
wpdmpp_get_cart_total();
```

### Orders

```php
use WPDMPP\Libs\Order;

// Create order
$order_id = WPDMPP()->order->open();

// Get order
$order = new Order($order_id);

// Update order
Order::update(['payment_status' => 'Completed'], $order_id);

// Complete order
Order::complete_order($order_id);

// Get by transaction ID
$order = (new Order())->getOrderByTID($trans_id);
```

### Pricing

```php
wpdmpp_effective_price($product_id);     // Get final price
wpdmpp_price_format($amount);            // Format with currency
wpdmpp_currency_code();                  // Get currency code
wpdmpp_waytocart($product, 'btn-info');  // Add to cart button
```

### URLs

```php
wpdmpp_orders_page("id={$order_id}");    // Order details page
wpdmpp_guest_order_page("order_id=$id"); // Guest order page
wpdmpp_checkout_page();                  // Checkout page
```

---

## Session Management

```php
use WPDM\__\Session;

// Set session value (default 30 min expiry)
Session::set('guest_order', $order_id, 18000);

// Get session value
$order_id = Session::get('guest_order');

// Clear session
Session::clear('guest_order');
```

---

## Hooks & Filters

### Actions

```php
// Order lifecycle
do_action('wpdm_before_placing_order', $order_data);
do_action('wpdmpp_after_checkout', $order);
do_action('wpdmpp_payment_completed', $order_id);

// Cart
do_action('wpdmpp_cart_updated');
do_action('wpdmpp_item_added_to_cart', $product_id);
```

### Filters

```php
// Payment gateways
apply_filters('wpdmpp_payment_gateways', $gateways);

// Pricing
apply_filters('wpdmpp_cart_total', $total);
apply_filters('wpdmpp_product_price', $price, $product_id);

// Order
apply_filters('wpdmpp_order_data', $data, $order_id);
```

---

## PayPal Smart Buttons Integration

### Server-Side (REST API)

```php
use WPDMPP\Payment\Gateways\PayPalGateway;

$paypal = new PayPalGateway();

// Create order
$order = $paypal->createOrder($orderId, $amount, $description);

// Capture payment
$capture = $paypal->captureOrder($paypalOrderId);

// Get client config for JS
$config = $paypal->getSmartButtonsConfig($orderId, $amount);
```

### Client-Side (JavaScript)

```javascript
// Load PayPal SDK
loadScript(`https://www.paypal.com/sdk/js?client-id=${clientId}&currency=${currency}`)
    .then(() => {
        paypal.Buttons({
            createOrder: async (data, actions) => {
                const response = await fetch('/wp-json/wpdmpp/v1/checkout/paypal/create', {
                    method: 'POST',
                    body: JSON.stringify({ order_id: orderId }),
                });
                const result = await response.json();
                return result.data.paypal_order_id;
            },
            onApprove: async (data, actions) => {
                const response = await fetch('/wp-json/wpdmpp/v1/checkout/paypal/capture', {
                    method: 'POST',
                    body: JSON.stringify({
                        paypal_order_id: data.orderID,
                        order_id: orderId,
                    }),
                });
                const result = await response.json();
                if (result.success) {
                    window.location.href = result.data.redirect;
                }
            },
        }).render('#paypal-button-container');
    });
```

---

## Constants

```php
WPDMPP_VERSION         // Plugin version
WPDMPP_BASE_DIR        // Plugin directory path
WPDMPP_BASE_URL        // Plugin URL
WPDMPP_TEXT_DOMAIN     // 'wpdm-premium-packages'
WPDMPP_ADMIN_CAP       // Admin capability
```

---

## Coding Standards

### Namespaces

- New code: `WPDMPP\` namespace with PSR-4
- Legacy code: `WPDMPP\Libs\` namespace

### Security

```php
// Always sanitize input
$email = sanitize_email($_POST['email']);
$text = sanitize_text_field($_POST['text']);

// Use prepared statements
$wpdb->prepare("SELECT * FROM {$wpdb->prefix}ahm_orders WHERE ID = %d", $id);

// Escape output
echo esc_html($text);
echo esc_attr($attribute);
echo esc_url($url);
```

### REST API Responses

```php
// Success
return new \WP_REST_Response([
    'success' => true,
    'data' => $data,
    'message' => 'Success message',
], 200);

// Error
return new \WP_REST_Response([
    'success' => false,
    'message' => 'Error message',
    'errors' => $validation_errors,
], 400);
```

---

## Testing

### Test Gateway

Enable `TestPay` gateway in development for testing checkout flow:

1. Enable WP_DEBUG in wp-config.php
2. Go to Premium Packages > Settings > Payment
3. Enable "Test Payment" gateway
4. Use test gateway to complete orders without real payment

### Simulating Failures

```php
// In settings, enable "Simulate payment failures" for TestPay
// All TestPay payments will fail, useful for error handling tests
```

---

## Migration Notes

### Legacy to New Architecture

The new architecture coexists with legacy code. The Plugin class initializes all new services:

```php
// In main plugin file (no legacy fallback needed since Feb 2026)
if (class_exists('\WPDMPP\Core\Plugin')) {
    \WPDMPP\Core\Plugin::instance()->init();
}
```

### Legacy Cleanup Status (February 2026)

**Files moved to `trash/` folder (safe to remove):**
| File | Reason | Replacement |
|------|--------|-------------|
| `CheckoutAPI.php` | `init()` was empty, fallback never reached | `Plugin::init()` |
| `MiniCartAPI.php` | REST routes migrated | `MiniCartService::registerSettingsRoutes()` |
| `SellerDashboard.php` | Empty bridge, not instantiated | `ShortcodeService` |
| `payout-methods/PayPal.php` | Tiny bridge file | `PayoutService` |
| `payout-methods/Payoneer.php` | Tiny bridge file | `PayoutService` |
| `CustomActions.php` | 30 methods distributed to domain admin services | `OrderAdminService`, `PayoutAdminService`, `CustomerAdminService`, `LogAdminService`, `Payment.php`, `cart-functions.php` |

**Files deleted (dead code):**
| File | Reason |
|------|--------|
| `includes/menus/templates/note-templates.php` | Hooks were commented out; replaced by Vue.js in `order-notes.php` |

**Dead methods removed from `CustomActions.php` before migration:**
| Method | Reason |
|--------|--------|
| `verifyLicense()` | Not registered, not called from templates |
| `saveCart()` | Not registered, not called from templates |
| `getLicenseDetails()` | Not registered, not called from templates |
| `dieJson()` | Helper, not called |
| `getOrder()` | Helper, only used by dead `getLicenseDetails()` |

**Payment method migration completed (February 2026):**

All checkout callsites have been migrated to use `PaymentService` via bridge methods in `Payment.php`:
- `processCheckout()` → routes to `PaymentService::processPayment()`
- `getCheckoutButton()` → routes to `PayPalGateway::renderCheckoutButton()` or `getCheckoutFields()`
- `needsBillingForm()` → uses global billing/tax settings
- `getGatewayCheckoutForm()` → routes to `getCheckoutFields()`

Legacy payment method files moved to `trash/payment-methods-{Cash,Cheque,TestPay,Paypal}/`.

**CustomActions.php migration completed (February 2026):**

The monolithic `CustomActions.php` (800 lines, 30 methods) was decomposed into domain-specific admin services:

| Target Service | Methods | AJAX Actions |
|---------------|---------|--------------|
| `OrderAdminService` | 15 | `wpdmpp_add_refund`, `wpdmpp_update_order_status`, `wpdmpp_update_payment_method`, `wpdmpp_update_payment_status`, `wpdmpp_add_order_note`, `wpdmpp_order_confirmation_email`, `wpdmpp_change_transection_id`, `wpdmpp_updateOrderExpiryDate`, `delete_renew_entry`, `wpdmpp_updateOrderRenews`, `wpdmpp_edit_order`, `wpdmpp_admin_save_custom_order`, `wpdmpp_download_hostory`, `wpdmpp_acr_activity_log`, `wpdmpp_admin_cart_html`, `wpdmpp_empty_cart`, `wpdmpp_after_addtocart` |
| `PayoutAdminService` | 2 | `wpdmpp_change_payout_status`, `wpdmpp_payout_settings` |
| `CustomerAdminService` | 1 | `wpdmpp_recalculateCustomerValue` |
| `LogAdminService` (new) | 3 | `wpdmpp_clear_logs`, `wpdmpp_view_log`, `wpdmpp_download_log` |
| `Payment.php` | 1 | `wpdmpp_payment_intent` (payNow) |
| `cart-functions.php` | 1 | `wpdmpp_load_buynow_button` + `nopriv` |

**Key change:** The `wpdmpp_async_request` dynamic dispatcher was removed. Previously, some admin AJAX calls used `action=wpdmpp_async_request&execute=methodName`, which routed through a whitelist. Four operations (`updateOS`, `updatePM`, `updatePS`, `orderConfirmationEmail`) were broken because they weren't in the whitelist. All operations now use direct `wp_ajax_*` hooks.

**Template updates for the migration:**
- `src/Admin/Order/views/view-order.php` — 5 JS AJAX calls updated from `wpdmpp_async_request` to direct action hooks
- `src/Admin/Order/views/order-notes.php` — Form action changed to `wpdmpp_add_order_note`
- `templates/partials/order-notes.php` — Form action changed to `wpdmpp_add_order_note`

All services are registered in `Plugin.php::initAdminServices()` via `register()` pattern with `$registered` flag to prevent double-registration.

---

## Related Plugins

- **WordPress Download Manager** (Core) - Required
- **WPDM Amazon S3** - S3 storage integration
- **WPDM Stripe** - Stripe payment gateway
- **WPDM Newsletter** - Email marketing integration

---

## Recent Implementation Notes (January 2026)

### PayPal Smart Buttons Fix

**Issue:** PayPal JavaScript SDK throwing "Expected an order id to be passed" error.

**Root Cause:** The REST API response wraps data in a `data` property, but the JavaScript was accessing properties directly on the result:

```javascript
// WRONG - Accessing directly on result
return result.paypal_order_id;

// CORRECT - Access via data property
const data = result.data || result;
return data.paypal_order_id;
```

**Fix Applied to `assets/js/checkout-modern.js`:**

```javascript
.then(result => {
    if (!result.success) {
        throw new Error(result.message || config.strings.error);
    }
    // Store local order ID for capture (data is nested in result.data)
    const data = result.data || result;
    currentOrderId = data.order_id;
    return data.paypal_order_id;
})
```

### Cache Busting for Script Updates

When updating JavaScript files, use version suffix to bust browser cache:

```php
// In templates/checkout-modern/checkout.php
$asset_version = WPDMPP_VERSION . '.2';  // Add suffix for updates
wp_enqueue_script('wpdmpp-checkout-modern',
    WPDMPP_BASE_URL . 'assets/js/checkout-modern.js',
    ['jquery'],
    $asset_version,
    true
);
```

### PHP Reserved Keyword Issue

**Issue:** Using `NAMESPACE` as a class constant name causes PHP parse errors.

**Fix:** Changed `RestApi::NAMESPACE` to `RestApi::API_NAMESPACE`:

```php
// WRONG - NAMESPACE is reserved in PHP
class RestApi {
    const NAMESPACE = 'wpdmpp/v1';
}

// CORRECT - Use different constant name
class RestApi {
    const API_NAMESPACE = 'wpdmpp/v1';
}
```

### REST API Response Structure

All REST API responses follow this structure:

```php
// Success response
return new \WP_REST_Response([
    'success' => true,
    'data' => [
        'order_id' => $orderId,
        'paypal_order_id' => $paypalOrderId,
        // ... other data
    ],
    'message' => 'Order created successfully',
], 200);

// Error response
return new \WP_REST_Response([
    'success' => false,
    'message' => 'Error message here',
    'errors' => ['field' => 'Validation error'],
], 400);
```

### Legacy Bridge Pattern

The new payment gateway system coexists with legacy code via a bridge pattern in `includes/libs/Payment.php`:

```php
// Get the new PaymentService
private static function getPaymentService() {
    if (class_exists('\WPDMPP\Payment\PaymentService')) {
        return \WPDMPP\Payment\PaymentService::instance();
    }
    return null;
}

// Try new gateway first, fallback to legacy
public static function webHookListener($payment_method = '') {
    $paymentService = self::getPaymentService();
    if ($paymentService) {
        $gateway = $paymentService->getGateway($payment_method);
        if ($gateway) {
            return $gateway->handleWebhook();
        }
    }
    // ... fallback to legacy handling
}
```

---

## Troubleshooting

### PayPal Buttons Not Working

1. **Check browser console** for JavaScript errors
2. **Clear browser cache** or use incognito mode
3. **Verify REST API** is responding: `GET /wp-json/wpdmpp/v1/checkout/payment-methods`
4. **Check PayPal Client ID** is set in Premium Packages settings
5. **Verify nonce** is being passed in `X-WP-Nonce` header

### REST API 403 Errors

1. **Check nonce** - Ensure `X-WP-Nonce` header is included
2. **Verify permissions** - Some endpoints require admin capability
3. **Check permalink settings** - REST API requires pretty permalinks

### Gateway Not Appearing in Checkout

1. **Verify gateway is enabled** in settings
2. **Check `isEnabled()` method** returns true
3. **Register gateway** via `wpdmpp_payment_gateways` filter

---

## Frontend Dashboard (Feb 2026)

### UI Icons System

**File:** `src/UI/Icons.php` (227 lines)
**Namespace:** `WPDMPP\UI`

Centralized inline SVG icon helper using Lucide icon paths. No external icon library needed on the frontend.

```php
use WPDMPP\UI\Icons;

// Basic usage — returns SVG string
echo Icons::get('calendar', 18);        // 18px calendar icon
echo Icons::get('credit-card', 16);     // 16px credit card icon
echo Icons::get('check-circle', 24);    // 24px check circle icon

// With custom CSS class
echo Icons::get('download', 20, 'my-class');

// Available icons (50+): trash, edit, pencil, plus, save, search, close,
// check, check-circle, times-circle, copy, download, file, calendar,
// credit-card, shopping-cart, user, settings, clock, redo, circle-dot,
// chevron-down, chevron-right, arrow-left, eye, eye-off, filter, etc.
```

### Dashboard Stylesheet

**File:** `assets/css/wpdmpp-dashboard.css` (1244 lines)
**Enqueued at:** `wpdm-premium-packages.php:467`

Combined CSS for both orders list and order details pages with:
- CSS custom properties that fall back to WPDM global variables:
  ```css
  --o-primary: var(--color-primary, #6366f1);
  --o-primary-rgb: var(--color-primary-rgb, 99, 102, 241);
  --o-success: var(--color-success, #10b981);
  --o-success-rgb: var(--color-success-rgb, 16, 185, 129);
  ```
- Dark mode via `.wpdmpp-dark` class + `@media (prefers-color-scheme: dark)`
- BEM naming: `.wpdmpp-ol__*` (orders list), `.wpdmpp-od__*` (order details)
- Responsive breakpoints at 640px and 480px

### Orders List Template

**File:** `templates/partials/user-orders-list.php` (342 lines)
**BEM prefix:** `wpdmpp-ol__`

- Filter tabs: All / Completed / Processing / Expired / Cancelled
- Card-based order layout with status badge, items list, total
- Icons via `\WPDMPP\UI\Icons::get()`
- Overridable via `wpdm_tpl_path()`

### Order Details Template

**File:** `templates/partials/user-order-details.php` (653 lines)
**BEM prefix:** `wpdmpp-od__`

Key sections:
1. **Summary Cards** (3 columns): Status (with status-aware icon color), Date, Payment Method — each with colored icon circle
2. **Subscription Section** (if applicable): 3-card grid (Auto Renew, Next Renew Date, Renew Cycle) with action button below
3. **Order Items Table**: Product name, license, quantity, price
4. **Financial Totals** (integrated at bottom of items): Subtotal, Coupon Discount (conditional), Tax (conditional), Grand Total
5. **Downloads Section**: Download links for purchased items
6. **Order Notes**: Note submission form and list

**Status icon color mapping:**
```php
$status_icon_map = [
    'completed'  => 'check-circle',  // green
    'processing' => 'clock',         // yellow
    'expired'    => 'times-circle',  // blue
    'cancelled'  => 'close',         // red
    'refunded'   => 'redo',          // red
];
```

---

## Cart Module (v7.0.0+)

### New Cart Architecture

The cart system has been modernized with a clean PSR-4 architecture:

```
src/Cart/
├── CartItem.php              # Value object for cart items (immutable)
├── Cart.php                  # Collection class for CartItem objects
├── CartStorageInterface.php  # Storage abstraction interface
├── CartService.php           # Main orchestration singleton
└── Storage/
    └── OptionsStorage.php    # WordPress options-based storage
```

### CartService Usage

```php
use WPDMPP\Cart\CartService;

$cartService = CartService::instance();

// Add item to cart
$cart = $cartService->addItem($productId, [
    'quantity' => 2,
    'license' => 'extended',
    'extra_gigs' => ['gig_1', 'gig_2'],
]);

// Get cart data
$cart = $cartService->getCart();
$items = $cartService->getItems();
$total = $cartService->getTotal(true); // with tax

// Apply coupon
$result = $cartService->applyCoupon('SAVE20');
// Returns: ['success' => true, 'message' => '...', 'discount' => 20.00]

// Update quantity
$cartService->updateItemQuantity($productId, 3);

// Remove item
$cartService->removeItem($productId);

// Clear cart
$cartService->clearCart();

// Tax calculation
$tax = $cartService->calculateTax('US', 'CA');
```

### Cart REST API Endpoints

**Namespace:** `wpdmpp/v1`

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/cart` | GET | Get cart data |
| `/cart` | POST | Add item to cart |
| `/cart` | DELETE | Clear cart |
| `/cart/{id}` | PUT | Update item quantity |
| `/cart/{id}` | DELETE | Remove item from cart |
| `/cart/coupon` | POST | Apply coupon |
| `/cart/coupon` | DELETE | Remove coupon |
| `/cart/mini` | GET | Get mini cart data |
| `/cart/dynamic` | POST | Add dynamic item |
| `/cart/tax` | POST | Calculate tax |

### Legacy Bridge

The legacy `WPDMPP\Libs\Cart` class now delegates to the new `CartService`:

```php
// Access new CartService via legacy cart
$cartService = WPDMPP()->cart->service();

// Get cart as new Cart object
$cart = WPDMPP()->cart->getCartObject();

// Legacy methods still work (they delegate to new system)
WPDMPP()->cart->clear();      // Calls CartService::clearCart()
WPDMPP()->cart->isEmpty();    // Calls CartService::isEmpty()
```

### CartItem Value Object

```php
use WPDMPP\Cart\CartItem;

// Create from data
$item = new CartItem($productId, [
    'product_name' => 'My Product',
    'quantity' => 2,
    'price' => 29.99,
    'license' => ['id' => 'extended', 'info' => ['name' => 'Extended']],
    'extra_gigs' => [...],
]);

// Getters
$item->getProductId();
$item->getQuantity();
$item->getPrice();
$item->getGigsCost();
$item->getUnitTotal();   // price + gigs
$item->getLineTotal();   // (price + gigs) * qty - discounts

// Immutable updates (returns new instance)
$newItem = $item->withQuantity(5);
$newItem = $item->withCoupon('CODE', 10.00);
$newItem = $item->withoutCoupon();
```

### Cart Collection

```php
use WPDMPP\Cart\Cart;

$cart = new Cart($cartId);

// Item management
$cart->addItem($cartItem);
$cart->removeItem($productId);
$cart->updateQuantity($productId, 5);
$cart->getItem($productId);
$cart->hasItem($productId);

// Totals
$cart->getSubtotal();       // Sum of item subtotals
$cart->getTotalDiscount();  // Role + coupon discounts
$cart->getTotal();          // Subtotal - discounts
$cart->getTotalWithTax();   // Total + tax

// Coupon
$cart->applyCoupon('CODE', 10.00, 0, 'Note');
$cart->removeCoupon();
$cart->getCouponDiscount();

// Tax
$cart->setTax(5.00);
$cart->calculateTax(8.25);  // Calculate from rate

// Locking (for subscriptions)
$cart->lock();
$cart->unlock();
$cart->isLocked();

// Iterating (implements Countable, IteratorAggregate)
count($cart);
foreach ($cart as $item) { ... }
```

### Cart Storage Interface

Custom storage implementations can be created:

```php
use WPDMPP\Cart\CartStorageInterface;
use WPDMPP\Cart\Cart;

class CustomStorage implements CartStorageInterface {
    public function load(string $cartId): ?Cart { ... }
    public function save(Cart $cart): bool { ... }
    public function delete(string $cartId): bool { ... }
    // ... implement all interface methods
}

// Use custom storage
$cartService = CartService::instance();
$cartService->setStorage(new CustomStorage());
```

### Cart Events (Hooks)

```php
// Actions
do_action('wpdmpp_cart_updated', $cart);
do_action('wpdmpp_item_added_to_cart', $productId, $item, $cart);
do_action('wpdmpp_item_removed_from_cart', $productId, $cart);
do_action('wpdmpp_cart_cleared', $cartId);
do_action('wpdmpp_coupon_applied', $code, $discount, $cart);
do_action('wpdmpp_coupon_removed', $cart);
do_action('wpdmpp_dynamic_item_added', $itemId, $item, $cart);
do_action('wpdmpp_cart_transferred_to_user', $userId, $deviceId);

// Filters
apply_filters('wpdmpp_before_addtocart_item', $item, $productId, $data);
```

---

## Order Module (v7.0.0+)

### New Order Architecture

The order system has been modernized with a clean PSR-4 architecture:

```
src/Order/
├── OrderItem.php                # Value object for order items (immutable)
├── Order.php                    # Order entity class
├── OrderRepositoryInterface.php # Repository contract
├── OrderService.php             # Main orchestration singleton
└── Repository/
    └── DatabaseRepository.php   # Database storage implementation
```

### OrderService Usage

```php
use WPDMPP\Order\OrderService;

$orderService = OrderService::instance();

// Create order from cart
$order = $orderService->createFromCart($cartItems, $billingInfo, 'paypal');

// Get order by ID
$order = $orderService->getOrder('WPDMPP65A4B3C2');

// Get order by transaction ID
$order = $orderService->getOrderByTransactionId('TXN_123456');

// Get user orders
$orders = $orderService->getUserOrders($userId, true); // completed only

// Complete an order
$orderService->completeOrder($orderId, true, 'paypal');

// Cancel an order
$orderService->cancelOrder($orderId, 'Customer request');

// Refund an order
$orderService->refundOrder($orderId, 50.00, 'Partial refund');

// Check if user purchased a product
$hasPurchased = $orderService->hasPurchased($productId, $userId);

// Get purchased items for user
$items = $orderService->getPurchasedItems($userId);
```

### Order Entity

```php
use WPDMPP\Order\Order;

// Order statuses
Order::STATUS_PROCESSING;  // 'Processing'
Order::STATUS_COMPLETED;   // 'Completed'
Order::STATUS_EXPIRED;     // 'Expired'
Order::STATUS_CANCELLED;   // 'Cancelled'
Order::STATUS_REFUNDED;    // 'Refunded'

// Create from cart
$order = Order::fromCart($cartItems, $billingInfo, $paymentMethod);

// Getters
$order->getOrderId();        // e.g., 'WPDMPP65A4B3C2'
$order->getTransactionId();  // Payment gateway transaction ID
$order->getTotal();          // Order total
$order->getSubtotal();       // Before tax/discounts
$order->getTax();            // Tax amount
$order->getCouponDiscount(); // Coupon discount
$order->getOrderStatus();    // Current status
$order->getPaymentStatus();  // Payment status
$order->getBillingInfo();    // Billing array
$order->getItems();          // OrderItem[] array
$order->isCompleted();       // Check status
$order->canDownload();       // Can user download files
$order->getFormattedTotal(); // e.g., '$29.99'

// Iterate over items
foreach ($order as $item) {
    echo $item->getProductName();
}
```

### OrderItem Value Object

```php
use WPDMPP\Order\OrderItem;

// Create from cart item
$item = OrderItem::fromCartItem($productId, $orderId, $cartItemData, $customerId);

// Getters
$item->getProductId();
$item->getProductName();
$item->getQuantity();
$item->getPrice();           // Unit price
$item->getLicense();         // License array
$item->getLicenseName();     // License display name
$item->getExtraGigs();       // Extra add-ons
$item->getGigsCost();        // Cost of extra gigs
$item->getCouponDiscount();  // Per-item coupon discount
$item->getRoleDiscount();    // Per-item role discount
$item->getSubtotal();        // (price + gigs) * quantity
$item->getLineTotal();       // Subtotal - discounts
$item->getDownloadUrls();    // Array of download URLs
```

### Order REST API Endpoints

**Namespace:** `wpdmpp/v1`

| Endpoint | Method | Auth | Description |
|----------|--------|------|-------------|
| `/orders` | GET | User | Get orders for current user |
| `/orders/{id}` | GET | Owner | Get single order |
| `/orders/{id}/items` | GET | Owner | Get order items |
| `/orders/{id}/downloads` | GET | Owner | Get download links |
| `/purchases` | GET | User | Get all purchased items |
| `/admin/orders` | GET | Admin | List all orders (paginated) |
| `/admin/orders/{id}` | PUT | Admin | Update order |
| `/admin/orders/{id}` | DELETE | Admin | Delete order |
| `/admin/orders/{id}/complete` | POST | Admin | Complete order |
| `/admin/orders/{id}/cancel` | POST | Admin | Cancel order |
| `/admin/orders/{id}/refund` | POST | Admin | Refund order |
| `/admin/orders/{id}/note` | POST | Admin | Add note to order |
| `/admin/orders/statistics` | GET | Admin | Get order statistics |

### Legacy Bridge

The legacy `WPDMPP\Libs\Order` class now delegates to the new `OrderService`:

```php
// Access new OrderService via legacy order
$orderService = WPDMPP()->order->service();

// Get order as new Order object
$order = WPDMPP()->order->getOrderObject();

// New convenience methods with fallback
Order::completeOrderNew($orderId, $sendEmail, $paymentMethod);
Order::cancelOrderNew($orderId, $reason);
Order::getPurchasedItemsNew($userId);
Order::hasPurchasedNew($productId, $userId);
```

### Order Events (Hooks)

```php
// Actions
do_action('wpdmpp_new_order_created', $orderId);
do_action('wpdmpp_order_created', $order);
do_action('wpdmpp_order_updated', $orderId, $data);
do_action('wpdmpp_order_completed', $orderId);
do_action('wpdmpp_order_renewed', $orderId);
do_action('wpdmpp_order_cancelled', $orderId, $reason);
do_action('wpdmpp_order_expired', $orderId);
do_action('wpdmpp_order_refunded', $orderId, $amount, $reason);
do_action('wpdmpp_order_deleted', $orderId);
```

---

## Abandoned Order Recovery Module (v7.0.0+)

### Overview

The Abandoned Order Recovery module handles cart abandonment by queuing and sending recovery emails to customers who didn't complete their purchase. It processes orders in "Processing" status and sends configurable multi-stage recovery emails.

**Key Features:**
- Multi-stage recovery email campaigns
- Configurable email intervals
- Cart reload from recovery links
- Recovery statistics and tracking
- Activity logging per email

### New Architecture

```
src/Order/
└── AbandonedOrderService.php    # Main service class
```

### AbandonedOrderService Usage

```php
use WPDMPP\Order\AbandonedOrderService;

$abandonedService = AbandonedOrderService::instance();

// Or via Plugin container
$abandonedService = wpdmpp_plugin()->abandonedOrder();

// Check if recovery is enabled
$isEnabled = $abandonedService->isEnabled();

// Get recovery settings
$settings = $abandonedService->getSettings();
// Returns: ['enabled' => bool, 'email_count' => int, 'intervals' => [1, 3, 7]]

// Process abandoned orders queue (run daily via cron)
$queued = $abandonedService->processQueue();

// Send scheduled recovery emails (run daily via cron)
$sent = $abandonedService->sendRecoveryEmails();

// Get recovery statistics
$stats = $abandonedService->getStatistics();
// Returns: ['total_queued' => int, 'emails_sent' => int, 'pending' => int, 'orders_recovered' => int, 'recovery_rate' => float]

// Get pending recovery emails count
$pending = $abandonedService->getPendingCount();

// Get recovery emails for a specific order
$emails = $abandonedService->getOrderRecoveryEmails('WPDMPP65A4B3C2');

// Cancel pending recovery emails (when order is completed)
$cancelled = $abandonedService->cancelPendingEmails('WPDMPP65A4B3C2');

// Generate recovery URL for an order
$url = $abandonedService->getRecoveryUrl('WPDMPP65A4B3C2');
// Returns: 'https://example.com/acr/WPDMPP65A4B3C2/'

// Cleanup old recovery records (90+ days)
$deleted = $abandonedService->cleanup(90);
```

### Settings Options

Recovery is configured in Premium Packages settings:

| Option | Type | Description |
|--------|------|-------------|
| `acre_count` | int | Number of recovery email stages (0 = disabled) |
| `acre_interval` | string | Comma-separated days between emails (e.g., "1,3,7") |

### Recovery Flow

1. **Queue Processing** (daily cron):
   - Finds orders in "Processing" status from last 24 hours
   - Queues recovery emails for each configured stage
   - Calculates email send dates based on intervals

2. **Email Sending** (daily cron):
   - Checks for scheduled emails due today
   - For completed orders: sends admin notification
   - For pending orders: sends recovery email to customer
   - Updates activity log and marks as sent

3. **Cart Reload** (customer action):
   - Customer clicks recovery link (`/acr/ORDER_ID/`)
   - Order items are reloaded into cart
   - Customer is redirected to checkout

### Recovery URL Pattern

Recovery links follow this format:
```
https://yoursite.com/acr/WPDMPP65A4B3C2/
```

When clicked, the order's cart data is restored and the customer is redirected to the cart page.

### Database Table

**Table:** `{prefix}ahm_acr_emails`

| Column | Type | Description |
|--------|------|-------------|
| `ID` | int | Auto-increment primary key |
| `order_id` | varchar(100) | Order ID |
| `user_id` | int | Customer user ID |
| `name` | varchar(255) | Customer name |
| `email` | varchar(255) | Customer email |
| `order_date` | varchar(20) | Order date (Ymd format) |
| `stage` | int | Recovery email stage (1, 2, 3...) |
| `email_date` | varchar(20) | Scheduled send date (Ymd format) |
| `activity_log` | text | JSON array of activities |
| `sent` | int(1) | 0 = pending, 1 = sent |

### Email Templates

Recovery emails use these WPDM email templates:

| Template | Purpose |
|----------|---------|
| `order-recovery-email-1` | First recovery email |
| `order-recovery-email-2` | Second recovery email |
| `order-recovery-email-3` | Third recovery email |
| `recovered-order-confirmation` | Admin notification when order recovered |

### Available Email Placeholders

| Placeholder | Description |
|-------------|-------------|
| `{name}` | Customer name |
| `{orderid}` | Order ID |
| `{order_date}` | Order date |
| `{items}` | Order items table HTML |
| `{checkout_url}` | Recovery/checkout URL |

### Legacy Bridge

The legacy `WPDMPP\Libs\AbandonedOrderRecovery` class delegates to the new `AbandonedOrderService`:

```php
use WPDMPP\Libs\AbandonedOrderRecovery;

// Access new service
$service = AbandonedOrderRecovery::service();

// New convenience methods
AbandonedOrderRecovery::getStatistics();
AbandonedOrderRecovery::getPendingCount();
AbandonedOrderRecovery::isEnabled();
AbandonedOrderRecovery::getRecoveryUrl($orderId);
AbandonedOrderRecovery::cancelPendingEmails($orderId);
AbandonedOrderRecovery::cleanup(90);
```

### Recovery Events (Hooks)

```php
// Actions
do_action('wpdmpp_abandoned_orders_queued', $count);
do_action('wpdmpp_recovery_emails_sent', $count);
do_action('wpdmpp_recovery_email_sent', $orderId, $stage);
do_action('wpdmpp_order_recovered', $orderId);
do_action('wpdmpp_recovery_link_clicked', $orderId);
```

---

## Coupon Module (v7.0.0+)

### New Coupon Architecture

The coupon system has been modernized with a clean PSR-4 architecture:

```
src/Coupon/
├── Coupon.php                    # Coupon entity class with validation logic
├── CouponRepositoryInterface.php # Repository contract
├── CouponService.php             # Main orchestration singleton
└── Repository/
    └── DatabaseRepository.php    # Database storage implementation
```

### CouponService Usage

```php
use WPDMPP\Coupon\CouponService;

$couponService = CouponService::getInstance();

// Validate coupon
$result = $couponService->validateCoupon(
    'SAVE20',           // Coupon code
    150.00,             // Cart total
    $cartItems,         // Cart items array
    'user@email.com',   // Customer email (optional)
    123                 // Product ID (optional)
);
// Returns: ['valid' => bool, 'coupon' => Coupon|null, 'error' => string|null, 'discount' => float]

// Apply coupon to cart (validates and stores in session)
$result = $couponService->applyCoupon('SAVE20', $cartTotal, $cartItems, $email);
// Returns: ['success' => bool, 'message' => string, 'discount' => float|null]

// Remove applied coupon
$couponService->removeCoupon();

// Get currently applied coupon
$coupon = $couponService->getAppliedCoupon();

// Find best auto-apply coupon
$bestCoupon = $couponService->findBestAutoApplyCoupon($cartTotal, $cartItems);

// Auto-apply best coupon to cart
$result = $couponService->autoApplyCoupon($cartTotal, $cartItems);

// Calculate discount for current cart
$discount = $couponService->calculateDiscount($cartTotal, $cartItems);

// Increment usage after successful order
$couponService->incrementUsage('SAVE20');

// Admin: Create coupon
$result = $couponService->createCoupon([
    'code' => 'SUMMER25',
    'type' => 'percent',        // 'percent' or 'fixed'
    'discount' => 25,
    'min_order_amount' => 50,
    'max_order_amount' => 0,    // 0 = no max
    'product_id' => 0,          // 0 = all products
    'allowed_emails' => '',     // Comma-separated emails
    'expire_date' => '2026-12-31',
    'usage_limit' => 100,
    'auto_apply' => false,
]);

// Admin: Update coupon
$couponService->updateCoupon($couponId, ['discount' => 30]);

// Admin: Delete coupon
$couponService->deleteCoupon($couponId);

// Admin: Bulk delete
$couponService->bulkDeleteCoupons([1, 2, 3]);

// Admin: Get coupon statistics
$stats = $couponService->getCouponStats('SAVE20');

// Generate unique code
$code = $couponService->generateCode(8, 'SALE-');
```

### Coupon Entity

```php
use WPDMPP\Coupon\Coupon;

// Coupon types
Coupon::TYPE_PERCENT;  // 'percent'
Coupon::TYPE_FIXED;    // 'fixed'

// Error codes
Coupon::ERROR_NOT_FOUND;
Coupon::ERROR_EXPIRED;
Coupon::ERROR_USAGE_LIMIT;
Coupon::ERROR_MIN_AMOUNT;
Coupon::ERROR_MAX_AMOUNT;
Coupon::ERROR_PRODUCT_MISMATCH;
Coupon::ERROR_EMAIL_NOT_ALLOWED;

// Create from data
$coupon = Coupon::create([
    'code' => 'SAVE20',
    'type' => 'percent',
    'discount' => 20,
]);

// Getters
$coupon->getId();
$coupon->getCode();
$coupon->getDescription();
$coupon->getType();
$coupon->getDiscount();
$coupon->getMinOrderAmount();
$coupon->getMaxOrderAmount();
$coupon->getProductId();
$coupon->getAllowedEmails();
$coupon->getExpireDate();
$coupon->getUsageLimit();
$coupon->getUsed();
$coupon->isAutoApply();
$coupon->isExpired();
$coupon->isExhausted();
$coupon->hasUsageLimit();
$coupon->getRemainingUses();

// Validation
$result = $coupon->validate($cartTotal, $cartItems, $email, $productId);
// Returns: ['valid' => bool, 'error' => string|null]

// Calculate discount
$discount = $coupon->calculateDiscount($cartTotal, $cartItems, $productId);
```

### Coupon REST API Endpoints

**Namespace:** `wpdmpp/v1`

| Endpoint | Method | Auth | Description |
|----------|--------|------|-------------|
| `/coupon/validate` | POST | Public | Validate coupon code |
| `/coupon/apply` | POST | Public | Apply coupon to cart |
| `/coupon/applied` | GET | Public | Get currently applied coupon |
| `/coupon/applied` | DELETE | Public | Remove applied coupon |
| `/admin/coupons` | GET | Admin | List all coupons (paginated) |
| `/admin/coupons` | POST | Admin | Create new coupon |
| `/admin/coupons/{id}` | GET | Admin | Get single coupon |
| `/admin/coupons/{id}` | PUT | Admin | Update coupon |
| `/admin/coupons/{id}` | DELETE | Admin | Delete coupon |
| `/admin/coupons/bulk-delete` | POST | Admin | Bulk delete coupons |
| `/admin/coupons/{id}/stats` | GET | Admin | Get coupon statistics |
| `/admin/coupons/generate-code` | POST | Admin | Generate unique code |
| `/admin/coupons/expired` | GET | Admin | Get expired coupons |
| `/admin/coupons/exhausted` | GET | Admin | Get exhausted coupons |
| `/admin/coupons/count` | GET | Admin | Get coupon count |

### Legacy Bridge

The legacy `WPDMPP\Libs\CouponCodes` class now delegates to the new `CouponService`:

```php
use WPDMPP\Libs\CouponCodes;

// Access new CouponService via legacy class
$couponService = CouponCodes::service();

// New convenience methods with fallback
CouponCodes::validateCouponNew($code, $cartTotal, $cartItems, $email);
CouponCodes::applyCouponNew($code);
CouponCodes::removeCouponNew();
CouponCodes::getAppliedCouponNew();
CouponCodes::findBestAutoApplyCouponNew($cartTotal);
CouponCodes::createCouponNew($data);
CouponCodes::updateCouponNew($id, $data);
CouponCodes::deleteCouponNew($id);
CouponCodes::getCouponStatsNew($code);
CouponCodes::generateCodeNew($length, $prefix);
```

### Coupon Events (Hooks)

```php
// Actions
do_action('wpdmpp_coupon_applied', $coupon, $discount);
do_action('wpdmpp_coupon_removed', $coupon);
do_action('wpdmpp_coupon_auto_applied', $coupon, $discount);
do_action('wpdmpp_coupon_usage_incremented', $code);
do_action('wpdmpp_coupon_created', $coupon);
do_action('wpdmpp_coupon_updated', $coupon);
do_action('wpdmpp_coupon_deleted', $id, $coupon);
do_action('wpdmpp_coupons_bulk_deleted', $ids, $deleted);
```

### Database Schema

**Table:** `{prefix}ahm_coupons`

| Column | Type | Description |
|--------|------|-------------|
| `ID` | int | Auto-increment primary key |
| `code` | varchar(255) | Unique coupon code |
| `description` | text | Coupon description |
| `type` | enum('percent','fixed') | Discount type |
| `discount` | double | Discount amount or percentage |
| `min_order_amount` | int | Minimum order amount |
| `max_order_amount` | int | Maximum order amount (0=no limit) |
| `product` | int | Product ID (0=all products) |
| `allowed_emails` | text | Comma-separated allowed emails |
| `expire_date` | int | Unix timestamp (0=never expires) |
| `usage_limit` | int | Max uses (0=unlimited) |
| `used` | int | Current usage count |
| `auto_apply` | int(1) | Auto-apply flag |

---

## License Module (v7.0.0+)

### New License Architecture

The license system has been modernized with a clean PSR-4 architecture:

```
src/License/
├── License.php                    # License entity class with validation logic
├── LicenseRepositoryInterface.php # Repository contract
├── LicenseService.php             # Main orchestration singleton
└── Repository/
    └── DatabaseRepository.php     # Database storage implementation
```

### LicenseService Usage

```php
use WPDMPP\License\LicenseService;

$licenseService = LicenseService::getInstance();

// Validate license for domain
$result = $licenseService->validateLicense(
    'XXXXX-XXXXX-XXXXX-XXXXX',  // License key
    'example.com',              // Domain to validate
    true                        // Register domain if valid
);
// Returns: ['status' => 'VALID'|'INVALID'|'EXPIRED', 'message' => string, 'license' => License|null]

// Get or create license for order
$result = $licenseService->getOrCreateLicense(
    'ORDER123',   // Order ID
    456,          // Product ID
    3             // Domain limit
);
// Returns: ['success' => bool, 'license' => License|null, 'created' => bool]

// Find license by key
$license = $licenseService->findByLicenseNo('XXXXX-XXXXX-XXXXX-XXXXX');

// Find license by order and product
$license = $licenseService->findByOrderAndProduct('ORDER123', 456);

// Get licenses for order
$licenses = $licenseService->getLicensesForOrder('ORDER123');

// Get licenses for user
$licenses = $licenseService->getLicensesForUser($userId);

// Add domain to license
$result = $licenseService->addDomain($licenseId, 'newsite.com');

// Remove domain from license
$result = $licenseService->removeDomain($licenseId, 'oldsite.com');

// Clear all domains (admin)
$result = $licenseService->clearDomains($licenseId);

// Activate/deactivate license
$licenseService->activateLicense($licenseId);
$licenseService->deactivateLicense($licenseId);

// Generate unique license key
$key = $licenseService->generateLicenseKey();

// Admin: Create license
$result = $licenseService->createLicense([
    'order_id' => 'ORDER123',
    'product_id' => 456,
    'domain_limit' => 5,
    'status' => 1,
    'activation_date' => time(),
    'expire_date' => strtotime('+1 year'),
]);

// Admin: Update license
$licenseService->updateLicense($licenseId, ['domain_limit' => 10]);

// Admin: Delete license
$licenseService->deleteLicense($licenseId);

// Admin: Get license statistics
$stats = $licenseService->getStatistics();

// Get expired licenses
$expired = $licenseService->getExpiredLicenses();

// Get licenses expiring soon
$expiringSoon = $licenseService->getExpiringSoon(30); // Within 30 days
```

### License Entity

```php
use WPDMPP\License\License;

// Status constants
License::STATUS_ACTIVE;    // 1
License::STATUS_INACTIVE;  // 0

// Validation result codes
License::VALID;    // 'VALID'
License::INVALID;  // 'INVALID'
License::EXPIRED;  // 'EXPIRED'

// Error codes
License::ERROR_NOT_FOUND;      // 'LICENSE_KEY_NOT_FOUND'
License::ERROR_ORDER_ISSUE;    // 'ORDER_ISSUE'
License::ERROR_ORDER_EXPIRED;  // 'ORDER_EXPIRED'
License::ERROR_USAGE_LIMIT;    // 'USAGE_LIMIT_REACHED'
License::ERROR_INACTIVE;       // 'NOT_ACTIVE'
License::ERROR_INVALID_DOMAIN; // 'INVALID_DOMAIN'

// Create from data
$license = License::create([
    'order_id' => 'ORDER123',
    'product_id' => 456,
    'domain_limit' => 5,
]);

// Getters
$license->getId();
$license->getLicenseNo();
$license->getDomains();
$license->getDomainCount();
$license->getDomainLimit();
$license->getRemainingDomainSlots();
$license->getOrderId();
$license->getProductId();
$license->getActivationDate();
$license->getExpireDate();
$license->getExpirePeriod();
$license->getStatus();
$license->isActive();
$license->isExpired();
$license->hasUnlimitedDomains();
$license->isDomainLimitReached();

// Domain management
$license->hasDomain('example.com');
$license->addDomain('newsite.com');
$license->removeDomain('oldsite.com');
$license->clearDomains();

// Validation
$result = $license->validate('example.com');
// Returns: ['status' => string, 'error' => string|null, 'can_register' => bool]

// Generate key
$key = License::generateKey();  // e.g., 'XXXXX-XXXXX-XXXXX-XXXXX'

// Serialization
$array = $license->toArray();
$dbData = $license->toDatabase();
```

### License REST API Endpoints

**Namespace:** `wpdmpp/v1`

| Endpoint | Method | Auth | Description |
|----------|--------|------|-------------|
| `/license/validate` | POST | Public | Validate license for domain |
| `/license/{key}` | GET | Owner | Get license info |
| `/license/{key}/domains` | GET | Owner | Get domains for license |
| `/license/{key}/domains` | DELETE | Owner | Remove domain from license |
| `/admin/licenses` | GET | Admin | List all licenses (paginated) |
| `/admin/licenses` | POST | Admin | Create new license |
| `/admin/licenses/{id}` | GET | Admin | Get single license |
| `/admin/licenses/{id}` | PUT | Admin | Update license |
| `/admin/licenses/{id}` | DELETE | Admin | Delete license |
| `/admin/licenses/{id}/activate` | POST | Admin | Activate license |
| `/admin/licenses/{id}/deactivate` | POST | Admin | Deactivate license |
| `/admin/licenses/{id}/clear-domains` | POST | Admin | Clear all domains |
| `/admin/licenses/bulk-delete` | POST | Admin | Bulk delete licenses |
| `/admin/licenses/statistics` | GET | Admin | Get license statistics |
| `/admin/licenses/generate-key` | POST | Admin | Generate unique license key |
| `/admin/licenses/expired` | GET | Admin | Get expired licenses |
| `/admin/licenses/expiring-soon` | GET | Admin | Get licenses expiring soon |
| `/admin/licenses/by-product/{id}` | GET | Admin | Get licenses by product |
| `/admin/licenses/by-order/{id}` | GET | Admin | Get licenses by order |

### Legacy Bridge

The legacy `WPDMPP\Libs\LicenseManager` class now delegates to the new `LicenseService`:

```php
use WPDMPP\Libs\LicenseManager;

// Access new LicenseService via legacy class
$licenseService = LicenseManager::service();

// New convenience methods with fallback
LicenseManager::findById($id);
LicenseManager::findByLicenseNo($licenseNo);
LicenseManager::findByOrderAndProduct($orderId, $productId);
LicenseManager::validateLicenseNew($licenseKey, $domain);
LicenseManager::getOrCreateLicenseNew($orderId, $productId, $domainLimit);
LicenseManager::createLicenseNew($data);
LicenseManager::updateLicenseNew($id, $data);
LicenseManager::deleteLicenseNew($id);
LicenseManager::clearDomainsNew($id);
LicenseManager::removeDomainNew($id, $domain);
LicenseManager::getLicensesForOrderNew($orderId);
LicenseManager::getLicensesForUserNew($userId);
LicenseManager::getStatisticsNew();
```

### License Events (Hooks)

```php
// Actions
do_action('wpdmpp_license_created', $license);
do_action('wpdmpp_license_updated', $license);
do_action('wpdmpp_license_deleted', $id, $license);
do_action('wpdmpp_license_activated', $license);
do_action('wpdmpp_license_deactivated', $license);
do_action('wpdmpp_license_domain_registered', $license, $domain);
do_action('wpdmpp_license_domain_removed', $license, $domain);
do_action('wpdmpp_license_domains_cleared', $license);
```

### Database Schema

**Table:** `{prefix}ahm_licenses`

| Column | Type | Description |
|--------|------|-------------|
| `id` | int | Auto-increment primary key |
| `licenseno` | varchar(255) | Unique license key (XXXXX-XXXXX-XXXXX-XXXXX) |
| `domain` | text | Serialized array of registered domains |
| `status` | int | 1 = Active, 0 = Inactive |
| `oid` | varchar(100) | Order ID |
| `pid` | int | Product ID |
| `activation_date` | int | Unix timestamp of first activation |
| `expire_date` | int | Unix timestamp (0 = never expires) |
| `expire_period` | int | Expiration period in days |
| `domain_limit` | int | Max domains (0 = unlimited) |

---

## Product Module (v7.0.0+)

### Overview

The Product module handles pricing metadata for WPDM packages. Unlike traditional e-commerce products, this plugin doesn't create separate product posts - it adds pricing data as post meta to existing WPDM packages (post_type = `wpdmpro`).

**Key Concept:** Products are not separate entities. They are pricing metadata wrappers around WPDM packages.

### New Product Architecture

```
src/Product/
├── Product.php                    # Product entity class (pricing metadata wrapper)
├── ProductRepositoryInterface.php # Repository contract
├── ProductService.php             # Main orchestration singleton
└── Repository/
    └── MetaRepository.php         # Post meta storage implementation
```

### ProductService Usage

```php
use WPDMPP\Product\ProductService;

$productService = ProductService::getInstance();

// Get product by ID
$product = $productService->getProduct($productId);

// Check if product is premium (price > 0)
$isPremium = $productService->isPremium($productId);

// Get effective price (considers sale price)
$price = $productService->getPrice($productId);
$priceWithLicense = $productService->getPrice($productId, 'extended');

// Get discounted price (after role discount)
$discountedPrice = $productService->getDiscountedPrice($productId);

// Get price range (for products with license variations)
$range = $productService->getPriceRange($productId);
// Returns: [min_price, max_price]

// Check for active sale
$hasActiveSale = $productService->hasActiveSale($productId);
$saleInfo = $productService->getSaleInfo($productId);
// Returns: ['sale_price' => float, 'original_price' => float, 'expires' => timestamp, ...]

// License tiers
$licenses = $productService->getActiveLicenses($productId);
$licensePrice = $productService->getLicensePrice($productId, 'extended');
$licenseInfo = $productService->getLicenseInfo($productId, 'extended');
$hasLicenses = $productService->hasLicenseVariations($productId);

// Extra gigs (variations)
$variations = $productService->getVariations($productId);
$gigsCost = $productService->calculateGigsCost($productId, ['0_1', '1_0']);
$hasVariations = $productService->hasVariations($productId);

// Role discounts
$roleDiscount = $productService->getRoleDiscount($productId);  // percentage
$discountedRole = $productService->getDiscountedRole($productId);  // role name

// Customer role management
$productService->assignCustomerRole($productId, $userId);
$productService->removeCustomerRole($productId, $userId);
$assignRole = $productService->getAssignRole($productId);

// Product listings
$premiumProducts = $productService->getPremiumProducts(['posts_per_page' => 10]);
$onSaleProducts = $productService->getProductsOnSale();
$productsByLicense = $productService->getProductsByLicenseType('extended');
$productsByPrice = $productService->getProductsByPriceRange(10, 100);
$productsByCategory = $productService->getProductsByCategory('software');
$searchResults = $productService->searchProducts('keyword');
$recentProducts = $productService->getRecentProducts(10);
$bestSellers = $productService->getBestSellers(10);

// Statistics
$stats = $productService->getStatistics();
// Returns: ['total_premium' => int, 'on_sale' => int]

// Purchase verification
$orderId = $productService->hasPurchased($productId, $userId);
$downloadUrl = $productService->getCustomerDownloadURL($productId, $orderId);

// Save pricing data
$result = $productService->saveProduct($productId, [
    'base_price' => 29.99,
    'sales_price' => 19.99,
    'sales_price_expire' => strtotime('+30 days'),
    'license_enabled' => true,
    'licenses' => [...],
]);

// Get global license types
$licenseTypes = $productService->getGlobalLicenseTypes();
```

### Product Entity

```php
use WPDMPP\Product\Product;

// Create from post ID
$product = new Product($postId);

// Getters
$product->getId();
$product->getName();
$product->getProductCode();
$product->getBasePrice();
$product->getSalesPrice();
$product->getSalesPriceExpire();
$product->isPayAsYouWant();
$product->hasVariations();
$product->getVariations();
$product->isLicenseEnabled();
$product->getLicenses();
$product->isLicenseKeyRequired();
$product->getRoleDiscounts();
$product->getAssignRole();
$product->getFreeDownloads();

// Pricing methods
$product->isPremium();               // Has price > 0
$product->isSaleActive();            // Sale price is active
$product->getEffectivePrice();       // Current price (sale or base)
$product->getEffectivePrice('extended'); // Price for license tier
$product->getLicensePrice('extended');
$product->getLicenseInfo('extended');
$product->getActiveLicenses();
$product->getPriceRange();           // [min, max] for license products
$product->calculateGigsCost(['0_1', '1_0']);
$product->getRoleDiscount();         // Discount percentage for current user
$product->getRoleDiscount(true);     // Role name that gives discount
$product->getDiscountedPrice();      // Price after role discount

// Customer role management
$product->assignRoleToCustomer($userId);
$product->removeRoleFromCustomer($userId);

// Serialization
$array = $product->toArray();    // For API response
$meta = $product->toMeta();      // For saving to post meta

// Static helpers
Product::isPremiumProduct($productId);
Product::getProductPrice($productId, $licenseId);
```

### Product REST API Endpoints

**Namespace:** `wpdmpp/v1`

| Endpoint | Method | Auth | Description |
|----------|--------|------|-------------|
| `/products` | GET | Public | List premium products |
| `/products/{id}` | GET | Public | Get single product |
| `/products/{id}/price` | GET | Public | Get product price |
| `/products/{id}/licenses` | GET | Public | Get license tiers |
| `/products/{id}/variations` | GET | Public | Get extra gigs |
| `/products/{id}/calculate` | POST | Public | Calculate price with options |
| `/products/{id}/purchased` | GET | User | Check if user purchased |
| `/products/on-sale` | GET | Public | Get products on sale |
| `/products/best-sellers` | GET | Public | Get best selling products |
| `/products/recent` | GET | Public | Get recently added products |
| `/license-types` | GET | Public | Get global license types |
| `/admin/products` | GET | Admin | List all products (paginated) |
| `/admin/products/{id}` | GET | Admin | Get single product |
| `/admin/products/{id}` | PUT | Admin | Update product pricing |
| `/admin/products/{id}/pricing` | DELETE | Admin | Delete pricing (reset to free) |
| `/admin/products/statistics` | GET | Admin | Get product statistics |

### Pricing Meta Keys

All pricing data is stored as post meta on the `wpdmpro` post type:

| Meta Key | Type | Description |
|----------|------|-------------|
| `__wpdm_product_code` | string | Unique product code |
| `__wpdm_base_price` | float | Base product price |
| `__wpdm_sales_price` | float | Sale/promotional price |
| `__wpdm_sales_price_expire` | int | Sale expiration timestamp |
| `__wpdm_pay_as_you_want` | int (0/1) | Pay as you want enabled |
| `__wpdm_price_variation` | int (0/1) | Extra gigs enabled |
| `__wpdm_variation` | array | Extra gigs data structure |
| `__wpdm_enable_license` | int (0/1) | License variations enabled |
| `__wpdm_license` | array | Per-product license pricing |
| `__wpdm_enable_license_key` | int (0/1) | License key required |
| `__wpdm_discount` | array | Role-based discounts {'admin' => 10, ...} |
| `__wpdm_assign_role` | string | Role to assign on purchase |
| `__wpdm_free_downloads` | array | Free downloadable files |

### Extra Gigs Structure

```php
// __wpdm_variation structure
[
    0 => [  // Group 0
        'name' => 'Support Options',
        'options' => [
            0 => [
                'name' => '6 Months Support',
                'description' => 'Extended support period',
                'price' => 19.99,
            ],
            1 => [
                'name' => '12 Months Support',
                'description' => 'One year support',
                'price' => 29.99,
            ],
        ],
    ],
    1 => [  // Group 1
        'name' => 'Installation',
        'options' => [
            0 => [
                'name' => 'Installation Service',
                'description' => 'We install it for you',
                'price' => 49.99,
            ],
        ],
    ],
]

// Gig IDs are formatted as: "{group_index}_{option_index}"
// e.g., "0_1" = Group 0, Option 1 = "12 Months Support"
```

### License Pricing Structure

```php
// __wpdm_license structure (per-product pricing)
[
    'personal' => [
        'active' => 1,
        'price' => 29.99,
        'sale_price' => 19.99,      // Optional
        'sale_expire' => 1735689600, // Optional
    ],
    'extended' => [
        'active' => 1,
        'price' => 99.99,
    ],
    'developer' => [
        'active' => 0,  // Disabled for this product
        'price' => 299.99,
    ],
]

// Global license types (_wpdmpp_license option)
[
    'personal' => [
        'name' => 'Personal License',
        'domain' => 1,       // Max domains
        'validity' => 365,   // Days
    ],
    'extended' => [
        'name' => 'Extended License',
        'domain' => 5,
        'validity' => 365,
    ],
    'developer' => [
        'name' => 'Developer License',
        'domain' => 0,       // Unlimited
        'validity' => 0,     // Lifetime
    ],
]
```

### Legacy Bridge

The legacy `WPDMPP\Product` class now delegates to the new `ProductService`:

```php
use WPDMPP\Product;

// Access new ProductService via legacy class
$productService = Product::service();

// Get product entity from legacy object
$legacyProduct = new Product($postId);
$productEntity = $legacyProduct->getProductEntity();

// New convenience methods with fallback
Product::isPremiumNew($productId);
Product::getPriceNew($productId, $licenseId);
Product::getDiscountedPriceNew($productId, $licenseId);
Product::getPriceRangeNew($productId);
Product::hasActiveSaleNew($productId);
Product::getActiveLicensesNew($productId);
Product::getVariationsNew($productId);
Product::calculateGigsCostNew($productId, $selectedGigs);
Product::getRoleDiscountNew($productId);
Product::assignCustomerRoleNew($productId, $userId);
Product::removeCustomerRoleNew($productId, $userId);
Product::hasPurchasedNew($productId, $userId);
Product::getCustomerDownloadURLNew($productId, $orderId, $extras);
Product::saveProductNew($productId, $data);
Product::getStatisticsNew();
Product::getGlobalLicenseTypesNew();
```

### Product Events (Hooks)

```php
// Actions
do_action('wpdmpp_product_saved', $product);
do_action('wpdmpp_product_deleted', $productId);
```

---

## Customer Module (v7.0.0+)

### Overview

The Customer module manages users who have made purchases in the system. Customers are WordPress users with the `wpdmpp_customer` role. This module provides customer profile management, purchase history, spending tracking, and role-based access control.

**Key Concept:** Customers are WordPress users who have completed at least one order.

### New Customer Architecture

```
src/Customer/
├── Customer.php                    # Customer entity class
├── CustomerRepositoryInterface.php # Repository contract
├── CustomerService.php             # Main orchestration singleton
└── Repository/
    └── DatabaseRepository.php      # WordPress user-based implementation
```

### CustomerService Usage

```php
use WPDMPP\Customer\CustomerService;

$customerService = CustomerService::getInstance();

// Get customer by ID
$customer = $customerService->getCustomer($userId);

// Get customer by email
$customer = $customerService->getCustomerByEmail('user@example.com');

// Get all customers
$customers = $customerService->getCustomers();

// Get paginated customers
$result = $customerService->getCustomersPaginated(1, 20);
// Returns: ['customers' => Customer[], 'total' => int, 'pages' => int]

// Search customers
$customers = $customerService->searchCustomers('john');

// Count customers
$count = $customerService->countCustomers();

// Add customer role to user
$customerService->addCustomer($userId);

// Remove customer role from user
$customerService->removeCustomer($userId);

// Check if user is a customer
$isCustomer = $customerService->isCustomer($userId);

// Get total spent
$total = $customerService->getTotalSpent($userId);

// Calculate and update total spent
$total = $customerService->calculateTotalSpent($userId);

// Update last login
$customerService->updateLastLogin($userId);

// Get customer orders
$orders = $customerService->getCustomerOrders($userId);
$completedOrders = $customerService->getCustomerOrders($userId, true);

// Get purchased items
$items = $customerService->getPurchasedItems($userId);

// Process active roles (from product purchases)
$customerService->processActiveRoles($userId);

// Get top customers by spending
$topCustomers = $customerService->getTopCustomers(10);

// Get recent customers
$recentCustomers = $customerService->getRecentCustomers(10);

// Get customer statistics
$stats = $customerService->getStatistics();

// Get full customer profile
$profile = $customerService->getCustomerProfile($userId);

// Get customer info from order
$info = $customerService->getCustomerInfoFromOrder('ORDER123');
// Returns: ['name' => string, 'email' => string]

// Bulk operations
$customerService->syncCustomerRoles();           // Add role to users with orders
$customerService->recalculateAllTotalSpent();    // Refresh all totals
```

### Customer Entity

```php
use WPDMPP\Customer\Customer;

// Constants
Customer::ROLE;              // 'wpdmpp_customer'
Customer::META_TOTAL_SPENT;  // '__wpdmpp_total_spent'
Customer::META_LAST_LOGIN;   // '__wpdm_last_login_time'

// Create from different sources
$customer = Customer::fromId($userId);
$customer = Customer::fromUser($wpUser);
$customer = Customer::fromEmail('user@example.com');
$customer = Customer::create([
    'id' => 1,
    'email' => 'user@example.com',
    'first_name' => 'John',
    'last_name' => 'Doe',
]);

// Getters
$customer->getId();
$customer->getEmail();
$customer->getFirstName();
$customer->getLastName();
$customer->getFullName();          // "John Doe" or display name
$customer->getDisplayName();
$customer->getRegisteredDate();
$customer->getRegisteredTimestamp();
$customer->getFormattedRegisteredDate();
$customer->getTotalSpent();
$customer->getFormattedTotalSpent();  // e.g., "$150.00"
$customer->getLastLogin();
$customer->getFormattedLastLogin();
$customer->getAvatarUrl(96);
$customer->getAvatar(96);          // Avatar HTML
$customer->getUser();              // WP_User object

// Status checks
$customer->isCustomer();           // Has customer role
$customer->exists();               // Valid loaded customer
$customer->can('edit_posts');      // Capability check

// Role management
$customer->addCustomerRole();
$customer->removeCustomerRole();
$customer->getRoles();

// URLs
$customer->getAdminProfileUrl();   // Admin customer profile page
$customer->getEditUrl();           // WP user edit page

// Setters (fluent)
$customer->setTotalSpent(150.00);
$customer->setLastLogin(time());

// Serialization
$array = $customer->toArray();
$apiData = $customer->toApiResponse();
$minimal = $customer->toMinimalArray();  // For lists
```

### Customer REST API Endpoints

**Namespace:** `wpdmpp/v1`

#### Public/User Endpoints (requires login)

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/customer/profile` | GET | Get current user's customer profile |
| `/customer/orders` | GET | Get current user's orders |
| `/customer/purchases` | GET | Get current user's purchased items |
| `/customer/total-spent` | GET | Get current user's total spent |

#### Admin Endpoints (requires `WPDMPP_ADMIN_CAP`)

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/admin/customers` | GET | List all customers (paginated) |
| `/admin/customers/{id}` | GET | Get single customer profile |
| `/admin/customers/{id}/orders` | GET | Get customer's orders |
| `/admin/customers/{id}/purchases` | GET | Get customer's purchases |
| `/admin/customers/{id}/recalculate` | POST | Recalculate total spent |
| `/admin/customers/{id}/process-roles` | POST | Process product roles |
| `/admin/customers/{id}/add-role` | POST | Add customer role |
| `/admin/customers/{id}/remove-role` | POST | Remove customer role |
| `/admin/customers/top` | GET | Get top customers by spending |
| `/admin/customers/recent` | GET | Get recently registered customers |
| `/admin/customers/statistics` | GET | Get customer statistics |
| `/admin/customers/sync-roles` | POST | Sync customer roles (bulk) |
| `/admin/customers/recalculate-all` | POST | Recalculate all totals (bulk) |
| `/admin/customers/search` | GET | Search customers |
| `/admin/customers/by-order/{order_id}` | GET | Get customer info by order |

### Customer User Meta Keys

| Meta Key | Type | Description |
|----------|------|-------------|
| `__wpdmpp_total_spent` | float | Cached total amount spent |
| `__wpdm_last_login_time` | int | Last login Unix timestamp |

### Statistics Response

```php
$stats = $customerService->getStatistics();
// Returns:
[
    'total_customers' => 150,          // Total with customer role
    'new_this_month' => 25,            // New registrations this month
    'new_last_month' => 20,            // New registrations last month
    'growth_percentage' => 25.0,       // Month-over-month growth
    'total_revenue' => 15000.00,       // Total from completed orders
    'average_order_value' => 75.00,    // Average order amount
    'customers_with_orders' => 120,    // Customers with completed orders
]
```

### Legacy Bridge

The legacy `WPDMPP\Libs\User` class now delegates to the new `CustomerService`:

```php
use WPDMPP\Libs\User;

// Access new CustomerService via legacy class
$customerService = User::service();

// New convenience methods with fallback
User::getCustomerNew($userId);
User::getCustomerByEmailNew($email);
User::getCustomersNew($args);
User::getCustomersPaginatedNew($page, $perPage, $args);
User::searchCustomersNew($search, $args);
User::countCustomersNew($args);
User::isCustomerNew($userId);
User::addCustomerNew($userId);
User::removeCustomerNew($userId);
User::totalSpentNew($userId);
User::calculateSpentNew($userId);
User::processActiveRolesNew($userId);
User::getOrdersNew($userId, $completedOnly);
User::getPurchasedItemsNew($userId);
User::getTopCustomersNew($limit);
User::getRecentCustomersNew($limit);
User::getStatisticsNew();
User::getProfileNew($userId);
User::getCustomerInfoFromOrderNew($orderId);
User::updateLastLoginNew($userId);
User::syncCustomerRolesNew();
User::recalculateAllTotalsNew();
```

### Customer Events (Hooks)

```php
// Actions
do_action('wpdmpp_customer_added', $userId);
do_action('wpdmpp_customer_removed', $userId);
do_action('wpdmpp_customer_total_spent_refreshed', $userId, $total);
do_action('wpdmpp_customer_roles_processed', $userId, $items);
do_action('wpdmpp_all_customer_totals_recalculated', $count);
do_action('wpdmpp_customer_roles_synced', $count);
```

---

## Invoice Module (v7.0.0+)

### Overview

The Invoice module generates invoices from order data. Unlike traditional systems, invoices are NOT stored separately - they are dynamically generated from existing order records combined with company settings and billing information.

**Key Concept:** Invoice = Order Data + Billing Info + Company Settings + Items

### New Invoice Architecture

```
src/Invoice/
├── Invoice.php                    # Invoice entity class
├── InvoiceRepositoryInterface.php # Repository contract
├── InvoiceService.php             # Main orchestration singleton
└── Repository/
    └── DatabaseRepository.php     # Database implementation
```

### InvoiceService Usage

```php
use WPDMPP\Invoice\InvoiceService;

$invoiceService = InvoiceService::getInstance();

// Get invoice by order ID
$invoice = $invoiceService->getInvoice('WPDMPP65A4B3C2');

// Get renewal invoice
$invoice = $invoiceService->getRenewalInvoice('WPDMPP65A4B3C2', 1705536000);

// Get all invoices for customer
$invoices = $invoiceService->getCustomerInvoices($userId);

// Get paginated invoices for customer
$result = $invoiceService->getCustomerInvoicesPaginated($userId, 1, 20);
// Returns: ['invoices' => Invoice[], 'total' => int, 'pages' => int, 'page' => int, 'per_page' => int]

// Count customer invoices
$count = $invoiceService->countCustomerInvoices($userId);

// Get renewal invoices for an order
$renewals = $invoiceService->getOrderRenewals('WPDMPP65A4B3C2');

// Get all renewals for a customer
$renewals = $invoiceService->getCustomerRenewals($userId);

// Count renewal invoices for order
$count = $invoiceService->countOrderRenewals('WPDMPP65A4B3C2');

// Get invoice data for rendering
$data = $invoiceService->getInvoiceData('WPDMPP65A4B3C2', 0);

// Get order data
$order = $invoiceService->getOrderData('WPDMPP65A4B3C2');

// Get order items
$items = $invoiceService->getOrderItems('WPDMPP65A4B3C2');

// Get billing info
$billing = $invoiceService->getBillingInfo($userId, 'WPDMPP65A4B3C2');

// Get invoice settings
$settings = $invoiceService->getSettings();

// Save invoice settings
$invoiceService->saveSettings([
    'invoice_logo' => 'https://example.com/logo.png',
    'invoice_company_address' => 'Company Address Here',
    'invoice_thanks' => 'Thank you for your business!',
    'invoice_terms_acceptance' => 'Terms text...',
    'signature' => 'https://example.com/signature.png',
]);

// Get specific setting
$logo = $invoiceService->getSetting('invoice_logo', '');

// Get invoice statistics
$stats = $invoiceService->getStatistics();

// Access control
$canAccess = $invoiceService->userCanAccessInvoice('WPDMPP65A4B3C2');
$canAccess = $invoiceService->userCanAccessInvoice('WPDMPP65A4B3C2', $userId);
$guestCanAccess = $invoiceService->guestCanAccessInvoice('WPDMPP65A4B3C2');

// URL generation
$url = $invoiceService->getInvoiceUrl('WPDMPP65A4B3C2');
$url = $invoiceService->getInvoiceUrl('WPDMPP65A4B3C2', 1705536000); // With renewal date
$pdfUrl = $invoiceService->getInvoicePdfUrl('WPDMPP65A4B3C2');

// Helper methods
$isComplete = $invoiceService->isBillingInfoComplete($billingInfo);
$missing = $invoiceService->getMissingBillingFields($billingInfo);
$formatted = $invoiceService->formatPrice(29.99);
```

### Invoice Entity

```php
use WPDMPP\Invoice\Invoice;

// Create from order data
$invoice = Invoice::fromOrder($order, $items, $settings, $renewalDate);

// Getters - Order Info
$invoice->getOrderId();           // e.g., 'WPDMPP65A4B3C2'
$invoice->getTransactionId();     // Payment gateway transaction ID
$invoice->getPaymentStatus();     // 'Completed', 'Pending', etc.
$invoice->getPaymentMethod();     // 'paypal', 'stripe', etc.
$invoice->getOrderDate();         // Unix timestamp
$invoice->getFormattedOrderDate();// Formatted date string
$invoice->getExpireDate();        // Order expiration timestamp
$invoice->getCustomerId();        // Customer user ID

// Getters - Invoice Number
$invoice->getInvoiceNumber();     // e.g., 'INV-WPDMPP65A4B3C2' or 'INV-WPDMPP65A4B3C2-1705536000'
$invoice->getInvoiceDate();       // Order date or renewal date
$invoice->getFormattedInvoiceDate();
$invoice->isRenewal();            // True if this is a renewal invoice
$invoice->getRenewalDate();       // Renewal timestamp (0 for original)

// Getters - Financial
$invoice->getSubtotal();          // Before discounts
$invoice->getDiscount();          // Total discount amount
$invoice->getCouponDiscount();    // Coupon discount
$invoice->getRoleDiscount();      // Role-based discount
$invoice->getTax();               // Tax amount
$invoice->getTotal();             // Final total
$invoice->getFormattedTotal();    // e.g., '$29.99'
$invoice->getFormattedSubtotal();
$invoice->getFormattedDiscount();
$invoice->getFormattedTax();

// Getters - Items
$invoice->getItems();             // Array of order items
$invoice->getItemCount();         // Number of items

// Getters - Billing
$invoice->getBillingInfo();       // Full billing array
$invoice->getBillingName();       // "First Last"
$invoice->getBillingEmail();
$invoice->getBillingAddress();    // Formatted multi-line address
$invoice->getBillingPhone();
$invoice->getBillingCompany();
$invoice->getBillingTaxId();

// Getters - Company/Settings
$invoice->getCompanyInfo();       // ['logo' => '', 'address' => '', ...]
$invoice->getCompanyLogo();
$invoice->getCompanyAddress();
$invoice->getSignature();
$invoice->getThanksMessage();
$invoice->getTermsAcceptance();

// Serialization
$array = $invoice->toArray();       // Full data array
$apiData = $invoice->toApiResponse(); // For REST API response

// Static helpers
Invoice::formatPrice($amount);
Invoice::formatDate($timestamp);
```

### Invoice REST API Endpoints

**Namespace:** `wpdmpp/v1`

#### Public/User Endpoints

| Endpoint | Method | Auth | Description |
|----------|--------|------|-------------|
| `/invoice/{order_id}` | GET | Owner/Session | Get invoice for order |
| `/invoices` | GET | User | Get current user's invoices |
| `/invoice/{order_id}/renewals` | GET | Owner | Get renewal invoices for order |
| `/invoice/{order_id}/url` | GET | Owner | Get invoice URL (HTML or PDF) |

#### Admin Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/admin/invoices/{order_id}` | GET | Get invoice by order ID |
| `/admin/invoices/customer/{id}` | GET | Get invoices for customer |
| `/admin/invoices/settings` | GET | Get invoice settings |
| `/admin/invoices/settings` | POST | Update invoice settings |
| `/admin/invoices/statistics` | GET | Get invoice statistics |
| `/admin/invoices/renewals/customer/{id}` | GET | Get customer renewals |

### Invoice Settings

Settings are stored in the `_wpdmpp_settings` option:

| Key | Type | Description |
|-----|------|-------------|
| `invoice_logo` | string | URL to company logo |
| `invoice_company_address` | string | Company address (HTML allowed) |
| `invoice_thanks` | string | Thank you message |
| `invoice_terms_acceptance` | string | Terms and conditions text |
| `signature` | string | URL to signature image |

### Statistics Response

```php
$stats = $invoiceService->getStatistics();
// Returns:
[
    'total_invoices' => 1500,        // Completed orders
    'total_renewals' => 250,         // Renewal invoices
    'invoices_this_month' => 75,     // This month's invoices
    'total_revenue' => 45000.00,     // Total from completed orders
    'renewal_revenue' => 5000.00,    // Total from renewals
    'combined_revenue' => 50000.00,  // Total revenue
]
```

### Billing Info Structure

```php
[
    'first_name' => 'John',
    'last_name' => 'Doe',
    'company' => 'Acme Inc',
    'address_1' => '123 Main St',
    'address_2' => 'Suite 100',
    'city' => 'New York',
    'postcode' => '10001',
    'country' => 'US',
    'state' => 'NY',
    'email' => 'john@example.com',
    'order_email' => 'billing@example.com',
    'phone' => '+1-555-0123',
    'taxid' => 'US12345678',
]
```

### Database Tables Used

The Invoice module reads from existing tables (no separate invoice table):

| Table | Purpose |
|-------|---------|
| `{prefix}ahm_orders` | Order data for invoice generation |
| `{prefix}ahm_order_items` | Line items for invoice |
| `{prefix}ahm_order_renews` | Renewal payment records |

### Renewal Invoice Structure

Renewal invoices are stored in `ahm_order_renews`:

```php
// Renewal record structure
[
    'id' => 1,
    'order_id' => 'WPDMPP65A4B3C2',
    'date' => 1705536000,      // Renewal timestamp (used as identifier)
    'total' => 29.99,          // Renewal amount
    'trans_id' => 'TXN_123',   // Transaction ID
]
```

### Access Control

Invoices can be accessed by:
1. **Admins**: Can access all invoices
2. **Order owners**: Users whose `uid` matches the order
3. **Guests**: Via session-based access (using `guest_order` session key)

```php
// Check access in permission callback
public function checkInvoiceAccess(\\WP_REST_Request $request): bool
{
    $orderId = $request->get_param('order_id');

    // Admin can access all
    if (current_user_can(WPDMPP_ADMIN_CAP)) {
        return true;
    }

    // Check user access
    if (is_user_logged_in()) {
        return $this->service->userCanAccessInvoice($orderId);
    }

    // Check guest access via session
    return $this->service->guestCanAccessInvoice($orderId);
}
```

### Invoice Events (Hooks)

```php
// Actions
do_action('wpdmpp_invoice_settings_saved', $settings);
```

---

## Dashboard Module (v7.0.0+)

### Overview

The Dashboard module provides WordPress admin dashboard widgets for displaying sales statistics, recent orders, and top-selling products. Widgets use AJAX lazy loading with session-based caching for optimal performance.

**Key Features:**
- AJAX lazy loading with modern CSS spinner
- Session-based caching (configurable duration)
- Extensible widget system via interface
- Legacy bridge for backwards compatibility

### New Dashboard Architecture

```
src/Admin/Dashboard/
├── WidgetInterface.php           # Contract for widgets
├── AbstractWidget.php            # Base class with common functionality
├── DashboardService.php          # Widget orchestration singleton
└── Widgets/
    ├── SalesOverviewWidget.php   # Sales statistics by period
    ├── LatestOrdersWidget.php    # Recent completed orders
    ├── RecentSalesWidget.php     # Recently sold items
    └── TopSalesWidget.php        # Top selling products (90 days)
```

### DashboardService Usage

```php
use WPDMPP\Admin\Dashboard\DashboardService;

$dashboardService = DashboardService::getInstance();

// Get all registered widgets
$widgets = $dashboardService->getWidgets();

// Get specific widget
$salesWidget = $dashboardService->getWidget('sales_overview');

// Get widget data
$salesData = $dashboardService->getSalesOverview();
$ordersData = $dashboardService->getLatestOrders();
$recentSales = $dashboardService->getRecentSales();
$topSales = $dashboardService->getTopSales();

// Get dashboard summary for API
$summary = $dashboardService->getDashboardSummary();

// Clear widget caches
$dashboardService->clearWidgetCache('sales_overview');
$dashboardService->clearAllCaches();

// Add custom widget
$dashboardService->addWidget(new CustomWidget());

// Remove widget
$dashboardService->removeWidget('top_sales');
```

### Widget Interface

All widgets must implement `WidgetInterface`:

```php
interface WidgetInterface
{
    public function getId(): string;
    public function getTitle(): string;
    public function getPlaceholderCallback(): callable;
    public function render(): void;
    public function getData(): array;
    public function getAjaxAction(): string;
    public function getCacheKey(): string;
    public function getCacheDuration(): int;
    public function userCanView(): bool;
    public function register(): void;
}
```

### Creating Custom Widgets

```php
namespace WPDMPP\Admin\Dashboard\Widgets;

use WPDMPP\Admin\Dashboard\AbstractWidget;

class CustomWidget extends AbstractWidget
{
    protected string $id = 'custom_widget';
    protected string $title;
    protected int $cacheDuration = 1800; // 30 minutes

    public function __construct()
    {
        $this->title = __('Custom Widget', 'wpdm-premium-packages');
    }

    public function getData(): array
    {
        // Check cache first
        $cached = $this->getCachedData();
        if ($cached !== null) {
            return $cached;
        }

        // Compute data
        $data = [
            'key' => 'value',
        ];

        // Cache and return
        $this->setCachedData($data);
        return $data;
    }

    public function render(): void
    {
        $data = $this->getData();
        // Render widget HTML
    }
}
```

### Registering Custom Widgets

```php
// Via action hook
add_action('wpdmpp_register_dashboard_widgets', function($service) {
    $service->addWidget(new CustomWidget());
});

// Or directly
DashboardService::getInstance()->addWidget(new CustomWidget());
```

### Available Widgets

#### SalesOverviewWidget

Displays sales statistics for different time periods.

```php
$data = $dashboardService->getSalesOverview();
// Returns:
[
    'today' => 150.00,
    'yesterday' => 120.00,
    'this_week' => 850.00,
    'last_week' => 720.00,
    'this_month' => 3500.00,
    'last_month' => 2800.00,
    'this_year' => 45000.00,
    'total' => 125000.00,
    'daily_sales' => [
        '2026-01-11' => 50.00,
        '2026-01-12' => 75.00,
        // ... last 7 days
    ],
    'currency' => '$',
]
```

#### LatestOrdersWidget

Displays 5 most recent completed orders.

```php
$data = $dashboardService->getLatestOrders();
// Returns:
[
    'orders' => [
        [
            'order_id' => 'WPDMPP65A4B3C2',
            'user_id' => 123,
            'total' => 29.99,
            'date' => 1705536000,
            'time_ago' => '2 hours ago',
            'user' => [
                'id' => 123,
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'avatar' => 'https://...',
            ],
            'order_url' => 'https://...',
        ],
        // ... more orders
    ],
    'currency' => '$',
]
```

#### RecentSalesWidget

Displays 5 most recently sold individual items.

```php
$data = $dashboardService->getRecentSales();
// Returns:
[
    'items' => [
        [
            'product_id' => 456,
            'order_id' => 'WPDMPP65A4B3C2',
            'price' => 29.99,
            'quantity' => 2,
            'date' => 1705536000,
            'time_ago' => '3 hours ago',
            'product' => [
                'title' => 'Product Name',
                'thumbnail' => 'https://...',
            ],
            'is_deleted' => false,
            'order_url' => 'https://...',
        ],
        // ... more items
    ],
    'currency' => '$',
]
```

#### TopSalesWidget

Displays top 10 selling products from the last 90 days.

```php
$data = $dashboardService->getTopSales();
// Returns:
[
    'products' => [
        [
            'rank' => 1,
            'product_id' => 456,
            'sales' => 5000.00,
            'quantity' => 150,
            'progress' => 100.0,  // Percentage relative to top seller
            'product' => [
                'title' => 'Product Name',
                'thumbnail' => 'https://...',
            ],
            'is_deleted' => false,
            'product_url' => 'https://...',
        ],
        // ... more products
    ],
    'max_sales' => 5000.00,
    'period_days' => 90,
    'currency' => '$',
]
```

### Cache Configuration

Each widget has configurable cache duration:

| Widget | Default Cache | Cache Key Pattern |
|--------|--------------|-------------------|
| Sales Overview | 1 hour | `wpdmpp_sales_overview_YYYY-MM-DD-HH` |
| Latest Orders | 30 minutes | `wpdmpp_latest_orders_YYYY-MM-DD-HH` |
| Recent Sales | 30 minutes | `wpdmpp_recent_sales_YYYY-MM-DD-HH` |
| Top Sales | 24 hours | `wpdmpp_top_sales_YYYY-MM-DD` |

### Legacy Bridge (Optional)

**Note:** As of January 2026, the legacy `DashboardWidgets.php` file is **optional**. The `DashboardService` is now registered directly in `Plugin::initAdminServices()`, so dashboard widgets work without including the legacy file.

The legacy `WPDMPP\Libs\DashboardWidgets` class can still be used and delegates to the new `DashboardService`:

```php
use WPDMPP\Libs\DashboardWidgets;

// Access new DashboardService via legacy class
$dashboardService = DashboardWidgets::service();

// New convenience methods with fallback
DashboardWidgets::getSalesOverviewData();
DashboardWidgets::getLatestOrdersData();
DashboardWidgets::getRecentSalesData();
DashboardWidgets::getTopSalesData();
DashboardWidgets::getDashboardSummary();
DashboardWidgets::clearAllCaches();
DashboardWidgets::getAllWidgetsData();
```

### Dashboard Events (Hooks)

```php
// Actions
do_action('wpdmpp_register_dashboard_widgets', $dashboardService);
```

### AbstractWidget Helper Methods

The `AbstractWidget` class provides useful helpers:

```php
// Format currency amount
$formatted = $this->formatCurrency(29.99); // '$29.99'

// Get human-readable time difference
$timeAgo = $this->timeAgo(1705536000); // '2 hours ago'

// Batch fetch posts data (avoids N+1 queries)
$postsData = $this->batchFetchPosts([123, 456, 789]);
// Returns: [123 => ['title' => '...', 'thumbnail' => '...'], ...]

// Cache operations
$cached = $this->getCachedData();
$this->setCachedData($data);
$this->clearCache();

// Get template path (converts underscores to hyphens)
$path = $this->getTemplatePath();
// Widget ID 'sales_overview' → templates/dashboard-widgets/sales-overview.php
```

### Template Naming Convention

Widget IDs use underscores but template files use hyphens:

| Widget ID | Template File |
|-----------|---------------|
| `sales_overview` | `sales-overview.php` |
| `latest_orders` | `latest-orders.php` |
| `recent_sales` | `recent-sales.php` |
| `top_sales` | `top-sales.php` |

The `AbstractWidget::getTemplatePath()` method automatically converts underscores to hyphens.

### Loading Placeholder (AJAX Lazy Loading)

Widgets use a consistent loading placeholder with CSS spinner:

```html
<div id="wpdmpp-widget-{id}">
    <div class="wpdmpp-widget-loading">
        <div class="wpdmpp-widget-loading-spinner"></div>
        <div class="wpdmpp-widget-loading-text">Loading...</div>
    </div>
</div>
<script>
    jQuery(function($) {
        $('#wpdmpp-widget-{id}').load(ajaxurl, {
            action: 'wpdmpp_widget_{id}'
        });
    });
</script>
```

### CSS Variables for Widget Styling

Widgets use consistent CSS variables:

```css
:root {
    --wpdmpp-primary: #6366f1;
    --wpdmpp-primary-light: #eef2ff;
    --wpdmpp-success: #10b981;
    --wpdmpp-success-light: #ecfdf5;
    --wpdmpp-warning: #f59e0b;
    --wpdmpp-danger: #ef4444;
    --wpdmpp-text: #1e293b;
    --wpdmpp-text-muted: #64748b;
    --wpdmpp-border: #e2e8f0;
    --wpdmpp-bg: #f8fafc;
    --wpdmpp-radius: 10px;
    --wpdmpp-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.08);
}
```

---

## Metabox Module (v7.0.0+)

### Overview

The Metabox module manages all Premium Package metaboxes for the package edit screen, including the Pricing & Discounts tab and Sales Overview sidebar widget.

### MetaboxService

```
src/Admin/Metabox/
└── MetaboxService.php    # Package edit metaboxes
```

### MetaboxService Usage

```php
use WPDMPP\Admin\Metabox\MetaboxService;

$metaboxService = MetaboxService::getInstance();

// Register all metabox hooks (called automatically by Plugin::init())
$metaboxService->register();

// Get sales data for a product (for API use)
$salesData = $metaboxService->getSalesData($productId);

// Clear cache for a specific product
MetaboxService::clearCache($productId);
```

### Registered Metaboxes

| Metabox | Location | Description |
|---------|----------|-------------|
| Pricing & Discounts | Package Settings Tab | Product pricing, discounts, licenses configuration |
| Sales Overview | Sidebar | AJAX-loaded sales statistics for the product |

### Sales Data Response

```php
$salesData = $metaboxService->getSalesData($productId);
// Returns:
[
    'product_id' => 456,
    'today' => 150.00,
    'yesterday' => 120.00,
    'this_week' => 850.00,
    'last_week' => 720.00,
    'this_month' => 3500.00,
    'last_month' => 2800.00,
    'this_year' => 45000.00,
    'total' => 125000.00,
    'total_orders' => 250,
    'total_quantity' => 500,
    'currency' => '$',
]
```

### Metabox Hooks Registered

The `MetaboxService::register()` method registers these hooks:

```php
// Package form pricing section
add_action('wpdm-package-form-left', [$this, 'renderPricingMetabox']);

// Package settings tabs (Pricing & Discounts tab)
add_filter('wpdm_package_settings_tabs', [$this, 'addPricingTab']);

// Sales Overview metabox in sidebar
add_filter('wpdm_meta_box', [$this, 'addSalesOverviewMetabox']);

// AJAX handler for sales overview content
add_action('wp_ajax_product_sales_overview', [$this, 'ajaxLoadSalesOverview']);
```

### AJAX Lazy Loading

The Sales Overview metabox uses AJAX lazy loading for better performance:

1. Initial page load shows a loading spinner
2. JavaScript triggers AJAX request to `product_sales_overview` action
3. Content is cached in session for 30 minutes
4. Subsequent requests use cached data

### Cache Management

```php
// Clear cache when order is completed or product is updated
MetaboxService::clearCache($productId);

// Cache duration: 30 minutes (1800 seconds)
Session::set($cacheKey, $data, 1800);
```

---

## Settings Module (v7.0.0+)

### Overview

The Settings module manages Premium Package settings tabs and pages in the WPDM settings admin panel. It handles the "Premium Package" settings tab, privacy settings panel, and provides methods for reading and updating plugin settings.

### SettingsService

```
src/Admin/Settings/
└── SettingsService.php    # Settings tabs and pages
```

### SettingsService Usage

```php
use WPDMPP\Admin\Settings\SettingsService;

$settingsService = SettingsService::getInstance();

// Register all settings hooks (called automatically by Plugin::init())
$settingsService->register();

// Get a specific setting value (supports dot notation for nested values)
$clientId = $settingsService->getSetting('Paypal/client_id');
$orderValidity = $settingsService->getSetting('order_validity_period', 365);

// Update a specific setting value
$settingsService->updateSetting('Paypal/client_id', 'your_client_id');

// Get all settings
$allSettings = $settingsService->getAllSettings();

// Reset settings to defaults
$settingsService->resetSettings();
```

### Registered Hooks

The `SettingsService::register()` method registers these hooks:

```php
// Add Premium Package settings tab to WPDM settings
add_filter('add_wpdm_settings_tab', [$this, 'addSettingsTab']);

// Add privacy settings panel
add_filter('wpdm_privacy_settings_panel', [$this, 'renderPrivacySettings']);

// AJAX handler for saving settings
add_action('wp_ajax_wpdmpp_save_settings', [$this, 'ajaxSaveSettings']);
```

### Settings Tab

The settings tab is added to WPDM's admin settings page:

| Tab ID | Title | Icon |
|--------|-------|------|
| `ppsettings` | Premium Package | `fa-solid fa-basket-shopping` |

### Privacy Settings Panel

The privacy settings panel adds checkout privacy options:

- **Checkout Privacy Checkbox**: Require users to agree to privacy policy before checkout
- **Privacy Policy Label**: Customizable text for the checkbox label

### Settings Storage

All settings are stored in a single WordPress option:

| Option Key | Type | Description |
|------------|------|-------------|
| `_wpdmpp_settings` | array | Main settings array (nested structure) |

### Nested Settings Access

Settings support nested key access using slash notation:

```php
// Get nested setting
$clientId = $settingsService->getSetting('Paypal/client_id');

// Update nested setting
$settingsService->updateSetting('Paypal/sandbox', true);

// Example settings structure:
[
    'Paypal' => [
        'client_id' => 'xxx',
        'sandbox' => true,
    ],
    'order_validity_period' => 365,
    'checkout_page' => 123,
]
```

### Sanitization

Settings are automatically sanitized based on key patterns:

| Key Pattern | Sanitization Function |
|-------------|----------------------|
| Contains `email` | `sanitize_email()` |
| Contains `url` | `esc_url_raw()` |
| Contains `html` or `content` | `wp_kses_post()` |
| Default | `sanitize_text_field()` |

### AJAX Settings Save

The AJAX handler validates:
1. User has `WPDMPP_ADMIN_CAP` capability
2. Nonce verification (`wpdmpp_save_settings`)

```javascript
// Frontend AJAX call example
jQuery.post(ajaxurl, {
    action: 'wpdmpp_save_settings',
    __wpdmpp_settings_nonce: nonce,
    wpdmpp: {
        'Paypal/client_id': 'new_value',
        'order_validity_period': 365,
    }
});
```
