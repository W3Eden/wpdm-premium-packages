# WPDM Premium Packages - Development Roadmap

> **Current Version:** 6.2.0 → 7.0.0
> **Last Updated:** February 20, 2026
> **Status:** Active Development (Admin modules standalone, Legacy cleanup ~85% complete, Frontend dashboard redesign in progress)

---

## Recent Releases

### Version 6.2.0 (January 2026) ✅
- ✅ **Mini Cart Widget** - Dropdown, slide panel, and floating display styles
- ✅ **Nav Menu Integration** - Add cart to any menu via CSS class `wpdmpp-minicart`
- ✅ **REST API for Cart** - Real-time cart updates without page reload
- ✅ **Customer Export** - Export customer data from product edit page
- ✅ **Mobile-Responsive Cart** - Full-screen mode on mobile devices
- ✅ **Product Sales Overview Optimization** - Batch SQL queries, fixed SQL injection vulnerabilities

---

## Executive Summary

WPDM Premium Packages is a mature e-commerce solution for selling digital products. This roadmap outlines improvements across security, performance, UX, and new features to maintain competitiveness with modern e-commerce platforms.

---

## Phase 1: Security & Code Quality (Critical)
**Priority:** 🔴 High | **Timeline:** Immediate

### 1.1 SQL Injection Prevention
- [x] Audit all database queries in `/includes/libs/functions.php` ✅ (v6.2.0 - partial)
- [x] Replace direct variable concatenation with `$wpdb->prepare()` ✅ (v6.2.0 - sales overview)
- [x] Fix identified vulnerable functions:
  - [x] Product sales overview queries - batch optimized ✅ (v6.2.0)
  - [x] `wpdmpp_total_sales()` - already uses prepare() ✅
  - [x] `wpdmpp_daily_sales()` - already uses prepare() ✅
  - [x] `wpdmpp_recent_sales()` - already uses prepare() ✅
  - [x] `WPDMPremiumPackage::hasPurchased()` - fixed with prepare() ✅ (Jan 2026)
  - [x] `view-order.php` - order items and renews queries fixed ✅ (Jan 2026)
  - [x] `list-order-renews.php` - date queries and IN clause fixed ✅ (Jan 2026)
  - [x] `user-order-details.php` - renew count query fixed ✅ (Jan 2026)
  - [x] `cart-functions.php` - fixed table name bug + SQL injection ✅ (Jan 2026)
  - [x] `Order.php totalOrders()` - improved to strip ORDER BY from COUNT ✅ (Jan 2026)

### 1.2 Output Escaping
- [x] Add `esc_html()` to all admin template outputs ✅ (Jan 2026 - partial)
- [x] Add `esc_attr()` to all HTML attributes ✅ (Jan 2026 - partial)
- [ ] Add `esc_url()` to all URL outputs
- [x] Audit all `echo` statements in `/templates/` directory ✅ (Jan 2026 - partial)
  - [x] `view-order.php` - customer info, billing, IP, items, payment method ✅
  - [x] `manage-license.php` - license list table ✅
  - [x] `coupon-codes.php` - coupon list table ✅
  - [x] `list-order-renews.php` - order table, statistics ✅
  - [x] `edit-license.php` - license form inputs ✅
  - [x] `edit-coupon.php` - license form inputs ✅
  - [x] `payout-settings.php` - role commissions, payout duration ✅
  - [x] `note-templates.php` - template list table ✅
  - [x] `customers.php` - already properly escaped ✅

### 1.3 Access Control Improvements
- [x] Add rate limiting to guest order lookup ✅ (Jan 2026 - 5 attempts/15 min)
- [x] Verify order ownership before license unlock operations ✅ (already implemented)
- [ ] Implement CAPTCHA for guest checkout (optional)
- [x] Add brute-force protection for license validation API ✅ (Jan 2026 - 30 req/min per key, 100 req/min per IP)
- [x] Created `RateLimiter` utility class ✅ (Jan 2026 - reusable for other endpoints)

### 1.4 Error Handling
- [x] Replace `die()`/`exit()` with `wp_die()` or proper error responses ✅ (Jan 2026)
  - [x] `wpdm-premium-packages.php` - 30+ die() calls fixed
  - [x] `CustomActions.php` - 20+ die() calls fixed
  - [x] `cart-functions.php` - 12+ die() calls fixed
  - [x] `CouponCodes.php` - 6 die() calls fixed
  - [x] `functions.php` - 15+ die() calls fixed
  - [x] `LicenseManager.php` - Previously fixed
  - [x] `DashboardWidgets.php` - 8 die() calls fixed ✅ (Jan 2026)
  - [x] `Paypal.php` - 3 die() calls fixed ✅ (Jan 2026)
  - [x] `Order.php` - 2 die() calls fixed ✅ (Jan 2026)
  - [x] `AbandonedOrderRecovery.php` - 2 die() calls fixed ✅ (Jan 2026)
  - [x] `Payment.php` - 2 die() calls fixed ✅ (Jan 2026)
  - [x] `product-sales-overview.php` - 2 die() calls fixed ✅ (Jan 2026)
  - [x] `wpdm-pp-invoice.php` - 1 die() call fixed ✅ (Jan 2026)
  - [x] `invoices/default/invoice.php` - 1 die() call fixed ✅ (Jan 2026)
  - [x] `widget-cart.php` - 1 die() call → wp_send_json() ✅ (Jan 2026)
  - [x] Replaced `header()` redirects with `wp_safe_redirect()` + `exit`
  - [x] Replaced JSON echo + die with `wp_send_json()` family
  - [x] Added proper HTTP status codes where appropriate
- [x] Implement consistent error logging with custom Logger class ✅ (Jan 2026)
  - [x] Created `Logger.php` class with PSR-3 style log levels (emergency, alert, critical, error, warning, notice, info, debug)
  - [x] Log file rotation (5MB max, keeps 5 files), sensitive data redaction
  - [x] Specialized methods: `Logger::order()`, `Logger::payment()`, `Logger::exception()`
  - [x] Added settings UI in Basic Options for enable/disable logging, log level selection, log viewer
  - [x] Integrated into Order.php (createOrder, complete_order, renewal events)
  - [x] Integrated into Payment.php (webhook listener)
  - [x] Integrated into Paypal.php (webhook handling, subscription events)
- [ ] Add try-catch blocks for payment gateway operations
- [ ] Create error code constants for API responses

---

## Phase 2: Performance Optimization
**Priority:** 🟠 Medium-High | **Timeline:** Q1 2026

### 2.1 Database Query Optimization
- [x] Consolidate N+1 queries in dashboard widgets ✅ (Jan 2026)
  - [x] `sales-overview.php` - Already optimized with single batch query using CASE statements
  - [x] `top-sales.php` - Already optimized with batch `get_posts()` call
  - [x] `latest-orders.php` - Fixed: Added `cache_users()` to pre-fetch user data
  - [x] `recent-sales.php` - Fixed: Added batch `get_posts()` to pre-fetch product data
- [x] Add database indexes for frequently queried columns: ✅ (Jan 2026)
  - [x] `ahm_orders.uid`, `date`, `expire_date`, `order_status`, `payment_status`
  - [x] `ahm_orders` composite: `idx_uid_order_status`, `idx_payment_date`
  - [x] `ahm_order_items.oid`, `pid`, `sid`, `cid` + composite `idx_pid_oid`
  - [x] `ahm_licenses.licenseno`, `oid`, `pid`, `status` + composite `idx_license_status`
  - [x] `ahm_order_renews.order_id`, `date`
  - [x] `ahm_coupons.code`, `expire_date`
  - [x] `ahm_withdraws.uid`, `status`
- [x] Implement query result caching for sales statistics ✅ (Jan 2026 - list-orders.php, product-sales-overview.php)
- [ ] Use `$wpdb->get_results()` with ARRAY_A for memory efficiency

### 2.2 Caching Strategy
- [ ] Extend transient caching to all dashboard widgets
- [ ] Implement object caching for product pricing calculations
- [ ] Cache payment gateway configurations
- [x] Add cache invalidation hooks on order/product updates ✅ (Jan 2026 - hooks.php)

### 2.3 Asset Optimization
- [ ] Minify CSS/JS files for production
- [ ] Implement conditional asset loading (only on relevant pages)
- [ ] Lazy load country/state JSON data
- [ ] Use WordPress asset versioning for cache busting

### 2.4 AJAX Optimization
- [ ] Debounce tax calculation requests
- [ ] Batch multiple cart operations into single requests
- [ ] Implement request queuing for concurrent operations

---

## Phase 3: User Experience Improvements
**Priority:** 🟡 Medium | **Timeline:** Q1-Q2 2026

### 3.1 Modern Checkout Experience
- [x] Single-page checkout option (AJAX-based) ✅ (Jan 2026 - `templates/checkout-modern/checkout.php`)
- [x] Real-time cart updates without page reload ✅ (Jan 2026 - REST API + checkout-modern.js)
- [x] PayPal Smart Buttons integration ✅ (Jan 2026 - Server-side order creation/capture)
- [ ] Improved mobile checkout experience
- [ ] Address autocomplete integration (Google Places API)
- [ ] Express checkout buttons (Apple Pay, Google Pay)

### 3.2 Enhanced Cart Features
- [x] Mini-cart dropdown in header ✅ (v6.2.0)
- [x] Mini-cart slide panel option ✅ (v6.2.0)
- [x] Mini-cart floating button option ✅ (v6.2.0)
- [x] Nav menu integration via CSS class ✅ (v6.2.0)
- [x] Real-time cart updates via REST API ✅ (v6.2.0)
- [ ] Cart quantity +/- buttons
- [ ] Save cart for later (persistent)
- [ ] Share cart via link
- [ ] Cart abandonment popup (exit intent)

### 3.3 Improved Order Management
- [ ] Order status timeline visualization
- [ ] Estimated delivery/access information
- [ ] Order tracking for physical add-ons
- [ ] Print-friendly invoice design
- [ ] PDF invoice generation

### 3.4 Customer Dashboard Redesign
- [x] **Orders List Template Redesign** ✅ (Feb 2026 - `templates/partials/user-orders-list.php`)
  - [x] Modern card-based layout with BEM naming (`wpdmpp-ol__*`)
  - [x] Filter tabs by order status (All, Completed, Processing, Expired, Cancelled)
  - [x] Status badges with color-coded indicators
  - [x] Responsive design with mobile breakpoints
  - [x] Inline SVG icons via `\WPDMPP\UI\Icons` class (no Font Awesome dependency)
- [x] **Order Details Template Redesign** ✅ (Feb 2026 - `templates/partials/user-order-details.php`)
  - [x] 3 summary cards with colored icon circles (Status, Date, Payment Method)
  - [x] Status-aware icon colors (green=completed, yellow=processing, blue=expired, red=cancelled/refunded)
  - [x] Financial totals integrated inside items table (not separate floating box)
  - [x] Conditional coupon/tax rows (only show when > 0)
  - [x] 3-card subscription grid (Auto Renew, Next Renew Date, Renew Cycle) with action button below
  - [x] Inline SVG icons via `\WPDMPP\UI\Icons` class
- [x] **Dashboard Stylesheet** ✅ (Feb 2026 - `assets/css/wpdmpp-dashboard.css`, 1244 lines)
  - [x] CSS custom properties with WPDM global variable fallbacks (`--o-primary: var(--color-primary, #6366f1)`)
  - [x] Dark mode support via `.wpdmpp-dark` class + `prefers-color-scheme: dark`
  - [x] Responsive breakpoints at 640px and 480px
- [x] **UI Icons System** ✅ (Feb 2026 - `src/UI/Icons.php`, 227 lines)
  - [x] Centralized Lucide SVG icon helper (`\WPDMPP\UI\Icons::get()`)
  - [x] 50+ icons: trash, edit, search, check, calendar, credit-card, download, etc.
  - [x] Configurable size, stroke width, CSS class
  - [x] No external icon library dependency
- [ ] Modern Vue.js-based dashboard (like WP Outreach)
- [ ] Quick reorder functionality
- [ ] Download history with version tracking
- [ ] License key copy-to-clipboard
- [ ] Subscription management interface

### 3.5 Admin UX Improvements
- [ ] Bulk order actions (complete, cancel, refund)
- [ ] Advanced order filtering (date range, status, product, customer)
- [ ] Order search improvements (by email, order ID, product)
- [ ] Drag-and-drop license type ordering
- [ ] Visual sales analytics dashboard

---

## Phase 4: New Payment Gateways
**Priority:** 🟡 Medium | **Timeline:** Q2 2026

### 4.1 Stripe Integration (Priority #1)
- [ ] Stripe Checkout integration
- [ ] Stripe Elements for on-site card input
- [ ] 3D Secure / SCA compliance
- [ ] Subscription billing with Stripe
- [ ] Stripe Connect for marketplace payouts

### 4.2 Additional Gateways
- [ ] Square payments
- [ ] Authorize.net
- [ ] Mollie (European payments)
- [ ] Razorpay (India)
- [ ] Paddle (SaaS billing)
- [ ] FastSpring (digital goods)

### 4.3 Alternative Payment Methods
- [ ] Buy Now, Pay Later (Klarna, Afterpay, Affirm)
- [ ] Cryptocurrency (Coinbase Commerce, BTCPay)
- [ ] Bank transfer with IBAN validation
- [ ] PayPal Pay Later

### 4.4 Payment Gateway Framework ✅ IMPLEMENTED (Jan 2026)
- [x] Create abstract payment gateway interface ✅ (`src/Payment/PaymentGatewayInterface.php`)
- [x] Abstract base gateway class ✅ (`src/Payment/AbstractGateway.php`)
- [x] Payment orchestration service ✅ (`src/Payment/PaymentService.php`)
- [x] Modern PayPal gateway with Smart Buttons ✅ (`src/Payment/Gateways/PayPalGateway.php`)
- [x] Cash, Cheque, TestPay gateways ✅ (`src/Payment/Gateways/`)
- [x] Unified webhook handling ✅ (via PaymentService)
- [x] Standardize gateway configuration UI ✅ (`GatewayFormBuilder` trait - Jan 18, 2026)
  - [x] Fluent API for form fields (textField, selectField, checkboxField, etc.)
  - [x] Type-safe with IDE autocompletion
  - [x] Consistent escaping (XSS-safe)
  - [x] Refactored all 4 gateways: PayPal, Cash, Cheque, TestPay
  - [x] Modern segmented radio button group for Status field (Disabled/Enabled/Admin Only)
  - [x] Color-coded status: red=Disabled, green=Enabled, amber=Admin Only
  - [x] Removed legacy payment gateway fallback code
- [ ] Gateway-agnostic refund processing
- [ ] Payment method icons library

---

## Phase 5: Advanced E-commerce Features
**Priority:** 🟢 Normal | **Timeline:** Q2-Q3 2026

### 5.1 Subscription & Recurring Billing
- [ ] Subscription product type
- [ ] Multiple billing intervals (weekly, monthly, yearly)
- [ ] Free trial periods
- [ ] Prorated upgrades/downgrades
- [ ] Dunning management (failed payment recovery)
- [ ] Subscription pause/resume
- [ ] Grace period configuration

### 5.2 Advanced Discount System
- [ ] Bundle discounts (buy X get Y)
- [ ] Volume/tiered pricing
- [ ] First-time customer discounts
- [ ] Referral discount codes
- [ ] Time-limited flash sales
- [ ] Coupon stacking rules
- [ ] Minimum quantity requirements

### 5.3 Tax Compliance
- [ ] EU VAT validation (VIES)
- [ ] Automatic tax calculation (TaxJar, Avalara integration)
- [ ] Tax-inclusive pricing option
- [ ] Digital goods tax rules by country
- [ ] Tax exemption for business customers
- [ ] Tax reporting exports

### 5.4 Multi-Currency Support
- [ ] Automatic currency detection by location
- [ ] Manual currency selector
- [ ] Real-time exchange rate updates
- [ ] Currency-specific pricing overrides
- [ ] Payment gateway currency routing

### 5.5 Inventory & Availability
- [ ] Limited quantity digital products
- [ ] Pre-orders with estimated availability
- [ ] Waitlist for out-of-stock items
- [ ] Product availability scheduling

---

## Phase 6: Marketplace Enhancements
**Priority:** 🟢 Normal | **Timeline:** Q3 2026

### 6.1 Vendor Management
- [ ] Vendor registration with approval workflow
- [ ] Vendor storefront pages
- [ ] Vendor rating and reviews
- [ ] Vendor commission tiers
- [ ] Vendor analytics dashboard

### 6.2 Payout Improvements
- [ ] Automatic scheduled payouts
- [ ] Minimum payout thresholds
- [ ] Payout holds for new vendors
- [ ] Multiple payout methods per vendor
- [ ] Payout history and statements

### 6.3 Product Submission
- [ ] Frontend product submission form
- [ ] Product approval workflow
- [ ] Version update submissions
- [ ] Changelog management
- [ ] Screenshot/preview management

---

## Phase 7: Analytics & Reporting
**Priority:** 🟢 Normal | **Timeline:** Q3-Q4 2026

### 7.1 Sales Analytics
- [ ] Revenue dashboard with charts (Chart.js)
- [ ] Product performance comparison
- [ ] Customer lifetime value (LTV)
- [ ] Average order value (AOV) tracking
- [ ] Conversion funnel analysis
- [ ] Refund rate monitoring

### 7.2 Customer Insights
- [ ] Customer segmentation (RFM analysis)
- [ ] Purchase behavior patterns
- [ ] Geographic sales distribution
- [ ] Customer acquisition sources
- [ ] Cohort analysis

### 7.3 Export & Reporting
- [ ] Scheduled report emails
- [ ] Custom date range reports
- [ ] CSV/Excel export for all data
- [ ] Tax report generation
- [ ] Accounting software integration (QuickBooks, Xero)

### 7.4 Real-time Notifications
- [ ] Slack/Discord sales notifications
- [ ] Daily/weekly sales summary emails
- [ ] Low inventory alerts
- [ ] High-value order alerts
- [ ] Refund/chargeback alerts

---

## Phase 8: API & Integrations
**Priority:** 🔵 Low | **Timeline:** Q4 2026

### 8.1 REST API
- [x] Cart REST API (GET, POST, DELETE) ✅ (v6.2.0)
- [x] Modern Cart REST API ✅ (Jan 2026 - `src/Api/Endpoints/CartEndpoint.php`)
  - [x] `GET /cart` - Get cart data
  - [x] `POST /cart` - Add item to cart
  - [x] `DELETE /cart` - Clear cart
  - [x] `PUT /cart/{id}` - Update item quantity
  - [x] `DELETE /cart/{id}` - Remove item
  - [x] `POST /cart/coupon` - Apply coupon
  - [x] `DELETE /cart/coupon` - Remove coupon
  - [x] `GET /cart/mini` - Get mini cart data
  - [x] `POST /cart/tax` - Calculate tax
- [x] Checkout REST API ✅ (Jan 2026 - `src/Api/Endpoints/CheckoutEndpoint.php`)
  - [x] `POST /checkout` - Create order from cart
  - [x] `POST /checkout/validate-billing` - Validate billing info
  - [x] `GET /checkout/payment-methods` - List available gateways
  - [x] `POST /checkout/paypal/create-order` - Create PayPal order
  - [x] `POST /checkout/paypal/capture` - Capture PayPal payment
- [x] Order REST API ✅ (Jan 2026 - `src/Api/Endpoints/OrderEndpoint.php`)
  - [x] `GET /orders` - Get user orders
  - [x] `GET /orders/{id}` - Get single order
  - [x] `GET /orders/{id}/items` - Get order items
  - [x] `GET /orders/{id}/downloads` - Get download links
  - [x] `GET /purchases` - Get purchased items
  - [x] `GET /admin/orders` - List all orders (admin)
  - [x] `PUT /admin/orders/{id}` - Update order (admin)
  - [x] `DELETE /admin/orders/{id}` - Delete order (admin)
  - [x] `POST /admin/orders/{id}/complete` - Complete order (admin)
  - [x] `POST /admin/orders/{id}/cancel` - Cancel order (admin)
  - [x] `POST /admin/orders/{id}/refund` - Refund order (admin)
- [x] Coupon REST API ✅ (Jan 2026 - `src/Api/Endpoints/CouponEndpoint.php`)
  - [x] `POST /coupon/validate` - Validate coupon code
  - [x] `POST /coupon/apply` - Apply coupon to cart
  - [x] `GET /coupon/applied` - Get applied coupon
  - [x] `DELETE /coupon/applied` - Remove applied coupon
  - [x] `GET /admin/coupons` - List all coupons (admin)
  - [x] `POST /admin/coupons` - Create coupon (admin)
  - [x] `GET /admin/coupons/{id}` - Get single coupon (admin)
  - [x] `PUT /admin/coupons/{id}` - Update coupon (admin)
  - [x] `DELETE /admin/coupons/{id}` - Delete coupon (admin)
  - [x] `POST /admin/coupons/bulk-delete` - Bulk delete (admin)
  - [x] `GET /admin/coupons/{id}/stats` - Get statistics (admin)
- [x] License REST API ✅ (Jan 2026 - `src/Api/Endpoints/LicenseEndpoint.php`)
  - [x] `POST /license/validate` - Validate license for domain
  - [x] `GET /license/{key}` - Get license info (owner)
  - [x] `GET /license/{key}/domains` - Get domains (owner)
  - [x] `DELETE /license/{key}/domains` - Remove domain (owner)
  - [x] `GET /admin/licenses` - List all licenses (admin)
  - [x] `POST /admin/licenses` - Create license (admin)
  - [x] `GET /admin/licenses/{id}` - Get single license (admin)
  - [x] `PUT /admin/licenses/{id}` - Update license (admin)
  - [x] `DELETE /admin/licenses/{id}` - Delete license (admin)
  - [x] `POST /admin/licenses/{id}/activate` - Activate (admin)
  - [x] `POST /admin/licenses/{id}/deactivate` - Deactivate (admin)
  - [x] `POST /admin/licenses/{id}/clear-domains` - Clear domains (admin)
  - [x] `POST /admin/licenses/bulk-delete` - Bulk delete (admin)
  - [x] `GET /admin/licenses/statistics` - Get statistics (admin)
  - [x] `POST /admin/licenses/generate-key` - Generate key (admin)
  - [x] `GET /admin/licenses/expired` - Get expired (admin)
  - [x] `GET /admin/licenses/expiring-soon` - Get expiring soon (admin)
  - [x] `GET /admin/licenses/by-product/{id}` - By product (admin)
  - [x] `GET /admin/licenses/by-order/{id}` - By order (admin)
- [x] Product REST API ✅ (Jan 2026 - `src/Api/Endpoints/ProductEndpoint.php`)
  - [x] `GET /products` - List premium products
  - [x] `GET /products/{id}` - Get single product
  - [x] `GET /products/{id}/price` - Get product price
  - [x] `GET /products/{id}/licenses` - Get license tiers
  - [x] `GET /products/{id}/variations` - Get extra gigs
  - [x] `POST /products/{id}/calculate` - Calculate price with options
  - [x] `GET /products/{id}/purchased` - Check if purchased (user)
  - [x] `GET /products/on-sale` - Get products on sale
  - [x] `GET /products/best-sellers` - Get best sellers
  - [x] `GET /license-types` - Get global license types
  - [x] `GET /admin/products` - List all products (admin)
  - [x] `PUT /admin/products/{id}` - Update product pricing (admin)
  - [x] `GET /admin/products/statistics` - Get statistics (admin)
- [x] Customer REST API ✅ (Jan 2026 - `src/Api/Endpoints/CustomerEndpoint.php`)
  - [x] `GET /customer/profile` - Get current user profile
  - [x] `GET /customer/orders` - Get current user orders
  - [x] `GET /customer/purchases` - Get purchased items
  - [x] `GET /customer/total-spent` - Get total spent
  - [x] `GET /admin/customers` - List all customers (admin)
  - [x] `GET /admin/customers/{id}` - Get customer profile (admin)
  - [x] `GET /admin/customers/{id}/orders` - Get customer orders (admin)
  - [x] `POST /admin/customers/{id}/recalculate` - Recalculate spent (admin)
  - [x] `GET /admin/customers/top` - Get top customers (admin)
  - [x] `GET /admin/customers/recent` - Get recent customers (admin)
  - [x] `GET /admin/customers/statistics` - Get statistics (admin)
- [x] Invoice REST API ✅ (Jan 2026 - `src/Api/Endpoints/InvoiceEndpoint.php`)
  - [x] `GET /invoice/{order_id}` - Get invoice for order (owner/session)
  - [x] `GET /invoices` - Get current user invoices
  - [x] `GET /invoice/{order_id}/renewals` - Get renewal invoices (owner)
  - [x] `GET /invoice/{order_id}/url` - Get invoice URL (owner)
  - [x] `GET /admin/invoices/{order_id}` - Get invoice (admin)
  - [x] `GET /admin/invoices/customer/{id}` - Get customer invoices (admin)
  - [x] `GET /admin/invoices/settings` - Get invoice settings (admin)
  - [x] `POST /admin/invoices/settings` - Update invoice settings (admin)
  - [x] `GET /admin/invoices/statistics` - Get invoice statistics (admin)
  - [x] `GET /admin/invoices/renewals/customer/{id}` - Get customer renewals (admin)
- [x] Full CRUD API for orders ✅ (via OrderEndpoint)
- [x] License validation API ✅ (via LicenseEndpoint)
- [ ] Webhook system for external integrations
- [ ] API authentication (OAuth 2.0 / API keys)
- [ ] API rate limiting
- [ ] API documentation (Swagger/OpenAPI)

### 8.2 Third-Party Integrations
- [ ] Zapier integration
- [ ] WooCommerce migration tool
- [ ] Email marketing (Mailchimp, ConvertKit, WP Outreach)
- [ ] CRM integration (HubSpot, Salesforce)
- [ ] Accounting (QuickBooks, Xero, FreshBooks)
- [ ] Help desk (Zendesk, Freshdesk, Help Scout)

### 8.3 Developer Tools
- [ ] Comprehensive hook documentation
- [ ] Code examples repository
- [ ] Extension development guide
- [ ] Payment gateway development kit
- [ ] Sandbox/test environment

---

## Phase 9: Mobile & Accessibility
**Priority:** 🔵 Low | **Timeline:** 2027

### 9.1 Mobile Experience
- [ ] Mobile-first checkout redesign
- [ ] Touch-friendly UI components
- [ ] Mobile wallet integration
- [ ] QR code payments
- [ ] SMS order notifications

### 9.2 Accessibility (WCAG 2.1)
- [ ] Keyboard navigation support
- [ ] Screen reader compatibility
- [ ] Color contrast compliance
- [ ] Focus indicators
- [ ] ARIA labels and roles

---

## Technical Debt & Maintenance

### Code Refactoring
- [x] Implement PSR-4 autoloading throughout ✅ (Jan 2026 - `src/autoload.php`)
- [x] Create service container for dependency injection ✅ (Jan 2026 - `src/Core/Container.php`)
- [x] Extract payment gateway base class ✅ (Jan 2026 - `src/Payment/AbstractGateway.php`)
- [x] Standardize error response format ✅ (Jan 2026 - `RestApi::error()`, `RestApi::success()`)
- [x] Modern Cart module with value objects ✅ (Jan 2026 - `src/Cart/`)
  - [x] CartItem value object (immutable)
  - [x] Cart collection class
  - [x] CartStorageInterface abstraction
  - [x] OptionsStorage implementation
  - [x] CartService orchestration
  - [x] CartEndpoint REST API
  - [x] Legacy bridge in includes/libs/Cart.php
- [x] Modern Order module with repository pattern ✅ (Jan 2026 - `src/Order/`)
  - [x] OrderItem value object (immutable)
  - [x] Order entity class with status management
  - [x] OrderRepositoryInterface abstraction
  - [x] DatabaseRepository implementation
  - [x] OrderService orchestration (complete, renew, cancel, refund)
  - [x] OrderEndpoint REST API (user + admin endpoints)
  - [x] Legacy bridge in includes/libs/Order.php
- [x] Modern Coupon module with repository pattern ✅ (Jan 2026 - `src/Coupon/`)
  - [x] Coupon entity class with validation logic
  - [x] CouponRepositoryInterface abstraction
  - [x] DatabaseRepository implementation
  - [x] CouponService orchestration (validate, apply, auto-apply, CRUD)
  - [x] CouponEndpoint REST API (public + admin endpoints)
  - [x] Legacy bridge in includes/libs/CouponCodes.php
- [x] Modern License module with repository pattern ✅ (Jan 2026 - `src/License/`)
  - [x] License entity class with domain management and validation
  - [x] LicenseRepositoryInterface abstraction
  - [x] DatabaseRepository implementation
  - [x] LicenseService orchestration (validate, register domain, CRUD)
  - [x] LicenseEndpoint REST API (public + admin endpoints)
  - [x] Legacy bridge in includes/libs/LicenseManager.php
- [x] Modern Product module with repository pattern ✅ (Jan 2026 - `src/Product/`)
  - [x] Product entity class (pricing metadata wrapper)
  - [x] ProductRepositoryInterface abstraction
  - [x] MetaRepository implementation (post meta storage)
  - [x] ProductService orchestration (pricing, licenses, variations)
  - [x] ProductEndpoint REST API (public + admin endpoints)
  - [x] Legacy bridge in includes/libs/Product.php
- [x] Modern Customer module with repository pattern ✅ (Jan 2026 - `src/Customer/`)
  - [x] Customer entity class (WordPress user wrapper)
  - [x] CustomerRepositoryInterface abstraction
  - [x] DatabaseRepository implementation (user-based)
  - [x] CustomerService orchestration (CRUD, spending, roles)
  - [x] CustomerEndpoint REST API (user + admin endpoints)
  - [x] Legacy bridge in includes/libs/User.php
- [x] Modern Invoice module with repository pattern ✅ (Jan 2026 - `src/Invoice/`)
  - [x] Invoice entity class (generated from order data)
  - [x] InvoiceRepositoryInterface abstraction
  - [x] DatabaseRepository implementation
  - [x] InvoiceService orchestration (retrieval, settings, access control)
  - [x] InvoiceEndpoint REST API (user + admin endpoints)
  - [x] Invoices generated dynamically from orders (no separate storage)
- [x] Modern Admin modules with service pattern ✅ (Jan 2026 - `src/Admin/`)
  - [x] Dashboard module (`src/Admin/Dashboard/`)
    - [x] WidgetInterface and AbstractWidget base class
    - [x] DashboardService orchestration
    - [x] SalesOverviewWidget, LatestOrdersWidget, RecentSalesWidget, TopSalesWidget
    - [x] AJAX lazy loading with session caching
    - [x] DashboardService registered directly in Plugin::initAdminServices() ✅ (Jan 18, 2026)
    - [x] Legacy bridge (DashboardWidgets.php) now optional ✅ (Jan 18, 2026)
    - [x] AbstractWidget template path: underscore→hyphen conversion ✅ (Jan 18, 2026)
  - [x] Metabox module (`src/Admin/Metabox/`)
    - [x] MetaboxService orchestration
    - [x] Pricing & Discounts tab registration
    - [x] Sales Overview sidebar metabox with AJAX loading
    - [x] Optimized batch SQL queries for sales data
  - [x] Settings module (`src/Admin/Settings/`)
    - [x] SettingsService orchestration
    - [x] Premium Package settings tab registration
    - [x] Privacy settings panel
    - [x] Nested key access for settings (e.g., 'Paypal/client_id')
    - [x] AJAX save handler with nonce verification
- [x] Legacy code cleanup - dead code removal ✅ (Feb 2026)
  - [x] Deleted `note-templates.php` (dead code, hooks commented out)
  - [x] Removed dead methods from `CustomActions.php` (`templatesMenu()`, `noteTemplates()`)
  - [x] Moved `CheckoutAPI.php` to trash (empty bridge, fallback never reached)
  - [x] Moved `MiniCartAPI.php` to trash (REST routes migrated to `MiniCartService`)
  - [x] Moved `SellerDashboard.php` to trash (empty bridge, not instantiated)
  - [x] Moved `payout-methods/PayPal.php` and `Payoneer.php` to trash (replaced by `PayoutService`)
  - [x] Updated `hooks.php` to use `MiniCartService` instead of `MiniCartAPI`
  - [x] Cleaned up empty directories (`includes/menus/templates/`, `includes/libs/payout-methods/`)
- [x] Migrate legacy payment method checkout flow to new `PaymentGatewayInterface` ✅ (Feb 2026)
  - [x] Added bridge methods to `Payment.php`: `processCheckout()`, `getCheckoutButton()`, `needsBillingForm()`, `getGatewayCheckoutForm()`
  - [x] Added `renderCheckoutButton()` to `PayPalGateway` for Smart Buttons in legacy AJAX context
  - [x] Updated all 5 callsites in 4 files to use bridge methods
  - [x] Moved `payment-methods/{Cash,Cheque,TestPay,Paypal}` to trash
  - [x] Removed `includes/libs/payment-methods/` directory
- [x] Migrate `CustomActions.php` to domain-specific admin services ✅ (Feb 2026)
  - [x] Distributed 30 methods from monolithic `CustomActions.php` to 5 target services
  - [x] `OrderAdminService` — 15 methods (order CRUD, status, notes, refunds, cart)
  - [x] `PayoutAdminService` — 2 methods (payout status, settings)
  - [x] `CustomerAdminService` — 1 method (recalculate customer value)
  - [x] `LogAdminService` — 3 methods (clear, view, download logs) — **new service**
  - [x] `Payment.php` — 1 method (`payNow` moved here, uses bridge methods)
  - [x] `cart-functions.php` — 1 method (`buyNowButton` as standalone function with `nopriv`)
  - [x] Fixed 4 broken AJAX operations (`updateOS`, `updatePM`, `updatePS`, `orderConfirmationEmail`) — were routed through broken `wpdmpp_async_request` dispatcher
  - [x] Updated 3 templates (`view-order.php`, admin `order-notes.php`, frontend `order-notes.php`) to use direct `wp_ajax_*` hooks
  - [x] Removed `wpdmpp_async_request` dispatcher from main plugin file
  - [x] Deleted 5 dead-code methods (`verifyLicense`, `saveCart`, `getLicenseDetails`, `dieJson`, `getOrder`)
  - [x] Moved `CustomActions.php` to `trash/`
- [ ] Remove remaining deprecated functions

### Testing
- [ ] Unit tests for core functions
- [ ] Integration tests for payment gateways
- [ ] E2E tests for checkout flow
- [ ] Performance benchmarking
- [ ] Security scanning automation

### Documentation
- [ ] Inline code documentation (PHPDoc)
- [ ] User documentation wiki
- [ ] Developer API reference
- [ ] Video tutorials
- [ ] Knowledge base articles

---

## Version Milestones

| Version | Focus Area | Status |
|---------|------------|--------|
| 6.2.0 | Mini Cart Widget, Customer Export, SQL fixes | ✅ Released |
| 6.3.0 | Abandoned Cart Recovery, Performance optimization | 🔄 Q1 2026 |
| 6.4.0 | Stripe integration | 📅 Q2 2026 |
| 6.5.0 | ~~Modern checkout experience~~ | ✅ Merged into 7.0.0 |
| 7.0.0 | **Modern checkout, Payment gateway framework, PSR-4 architecture, Legacy cleanup** | 🔄 In Progress |
| 7.1.0 | Vue.js admin dashboard, subscriptions | 📅 Q3 2026 |
| 7.2.0 | Advanced analytics | 📅 Q4 2026 |
| 7.3.0 | REST API v2, Webhooks | 📅 Q4 2026 |
| 8.0.0 | Marketplace 2.0 | 📅 2027 |

---

## Up Next: Cart Improvements & Remaining Quick Wins

**Focus:** UI polish and remaining quick wins now that the payment gateway migration is complete.

### Planned Work
- [ ] **Cart Improvements**
  - [ ] Cart quantity +/- buttons
  - [ ] Save cart for later
- [ ] **Minify CSS/JS files**
- [ ] **Add copy-to-clipboard for license keys**
- [ ] **Improve error messages**
- [ ] **Add bulk order status change**

### Recently Completed (Merged into 7.0.0)
- [x] **CustomActions.php Migration** ✅ (Feb 2026 — 30 methods distributed to domain services)
  - [x] Created `OrderAdminService.register()` with 15 AJAX handler methods
  - [x] Created `PayoutAdminService.register()` with 2 AJAX handler methods
  - [x] Created `CustomerAdminService.register()` with 1 AJAX handler method
  - [x] Created new `LogAdminService` with 3 log management handlers
  - [x] Moved `payNow()` to `Payment.php`, `buyNowButton()` to `cart-functions.php`
  - [x] Fixed 4 broken admin AJAX operations (were routed through broken dispatcher)
  - [x] Removed `wpdmpp_async_request` dispatcher + moved `CustomActions.php` to `trash/`
- [x] **Payment Method Migration** ✅ (Feb 2026 — all checkout callsites migrated to `PaymentService`)
  - [x] Added bridge methods to `Payment.php`: `processCheckout()`, `getCheckoutButton()`, `needsBillingForm()`, `getGatewayCheckoutForm()`
  - [x] Added `renderCheckoutButton()` to `PayPalGateway.php`
  - [x] Updated `place_order()`, `set_payment_method()`, `calculate_tax()` in main plugin file
  - [x] Updated `payNow()` to `Payment.php` (migrated from `CustomActions.php`)
  - [x] Updated `wpdmpp_pay_now()` in `cart-functions.php`
  - [x] Updated `CheckoutEndpoint.php` to use `PaymentService` directly
  - [x] Moved legacy `payment-methods/` to `trash/`
- [x] **Abandoned Cart Recovery** ✅ (`src/Order/AbandonedOrderService.php`)
- [x] **Database indexes** ✅ (22 indexes added)
- [x] **Legacy code cleanup** ✅ (6 files moved to trash, 1 deleted, empty dirs removed, async dispatcher removed)

---

## Quick Wins (Can Be Done Now)

1. ~~**Add `$wpdb->prepare()` to vulnerable queries**~~ ✅ Done (v6.2.0 + Jan 2026)
2. ~~**Add output escaping to admin templates**~~ ✅ Done (Jan 2026 - 9 templates fixed)
3. ~~**Implement rate limiting on guest order lookup**~~ ✅ Done (Jan 2026 - RateLimiter class)
4. ~~**Add database indexes**~~ ✅ Done (Jan 2026 - 22 indexes added)
5. ~~**Replace die() with wp_die()**~~ ✅ Done (Jan 2026 - 100+ calls fixed across 15 files)
6. ~~**Legacy dead code cleanup**~~ ✅ Done (Feb 2026 - 5 files trashed, 1 deleted, 2 dirs removed)
7. **Minify CSS/JS files** - 1 hour
8. **Add copy-to-clipboard for license keys** - 30 minutes
9. **Improve error messages** - 2 hours
10. **Add bulk order status change** - 3 hours

---

## Competitor Analysis

### Features to Match
| Feature | WooCommerce | EDD | Gumroad | WPDMPP |
|---------|-------------|-----|---------|--------|
| Mini Cart | ✅ | ✅ | ✅ | ✅ (v6.2.0) |
| Stripe | ✅ | ✅ | ✅ | ❌ |
| Subscriptions | ✅ | ✅ | ✅ | Partial |
| Multi-currency | ✅ | ✅ | ✅ | ❌ |
| Tax automation | ✅ | ✅ | ✅ | Manual |
| Analytics | ✅ | ✅ | ✅ | Basic |
| REST API | ✅ | ✅ | ✅ | ✅ (Full v7.0.0) |
| Mobile checkout | ✅ | ✅ | ✅ | ✅ (v6.2.0) |
| Abandoned Cart | ✅ | ✅ | ❌ | ✅ (v7.0.0) |

### Unique Advantages to Maintain
- Deep integration with WPDM file management
- Software licensing with domain validation
- Lightweight (no WooCommerce overhead)
- Seller/marketplace features built-in

---

## Success Metrics

### Key Performance Indicators
- Checkout conversion rate > 70%
- Page load time < 2 seconds
- Zero critical security vulnerabilities
- Customer support tickets < 5% of orders
- Payment success rate > 98%

### User Satisfaction
- Feature request implementation rate
- Bug fix response time < 48 hours
- Documentation coverage > 90%
- 5-star review ratio > 80%

---

*This roadmap is a living document and will be updated as priorities evolve.*
