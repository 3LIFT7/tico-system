# TICO System — Full Architecture & Flow Explanation

> **Purpose:** A handoff briefing for another Claude instance ("Cloud") so it can immediately understand how the TICO system works without having to re-explore the codebase. It covers the data model, every major user/admin flow, the integrations, and where to look in the code for each piece.

---

## Context

**TICO** is a PHP-based B2B e-commerce platform for **AL-Tarteel Investment Co. Ltd.**, a Sudanese company that sells industrial poultry equipment (egg production, slaughtering, feeding systems). It runs on XAMPP (Apache + MySQL on port `3307`) and is deployed at `c:\xampp\htdocs\TICO system`.

What makes it different from a vanilla web shop:
- **Dual pricing model**: products have either a **Fixed price** (buy directly) or are **RFQ_Only** (customer must request a quote — admin replies with a custom price, customer accepts, then checks out at the quoted price).
- **Hybrid chat**: there's both a rule-based AI "ShopAssist" chatbot for anonymous visitors *and* a human-staffed live chat for logged-in customers.
- **Stripe** for card payments, with full webhook signature verification and Stripe-driven refunds.
- A **14-day refund window** counted from `orders.delivered_at`, with photo attachments stored as proof.

Currency is **SDG (Sudanese Pound)** throughout.

---

## 1. Tech Stack & Configuration

| Layer | What | Where |
|---|---|---|
| Runtime | PHP 7.4+ (uses `str_starts_with`, `password_hash`) | XAMPP, Apache |
| Database | MySQL 5.7+ on port **3307**, schema `tico_system` | [config/database.php](config/database.php) (PDO, utf8mb4, prepared statements) |
| Payments | Stripe PHP SDK (`stripe/stripe-php`), Stripe.js on the client | [config/stripe.php](config/stripe.php) |
| Email | PHPMailer over Gmail SMTP (used for OTP/password reset) | `.env` (`SMTP_HOST=smtp.gmail.com`, `SMTP_PORT=587`) |
| Frontend | Vanilla PHP templates, Bootstrap 5.3 on admin, custom CSS on public site | `assets/css/`, `assets/js/` |
| Secrets | `.env` at repo root holds `STRIPE_SECRET_KEY`, `STRIPE_PUBLISHABLE_KEY`, `STRIPE_WEBHOOK_SECRET`, SMTP creds | Loaded by `config/stripe.php` |

There is **no external LLM** — the "AI assistant" is a keyword/state-machine bot, not an API call to Claude/OpenAI.

---

## 2. Directory Layout (the parts that matter)

```
TICO system/
├── config/                  database.php (PDO), stripe.php (SDK init from .env)
├── api/                     JSON endpoints (cart, chat, RFQ, payments, refunds, reviews, addresses)
├── admin/                   Admin dashboard pages + includes/{header,sidebar,footer}.php
├── customer/                Logged-in customer pages: my_orders, my_rfq, track_order, receipt, order_success
├── includes/                Shared site header/footer
├── assets/                  brochures/, css/, js/, images/
├── images/products/         Uploaded product photos (prod_*, gallery_*) and description images
├── uploads/                 User-uploaded files (refund proof photos, profile images)
├── vendor/                  Composer packages (Stripe SDK, PHPMailer)
├── *.sql + run_*_migration.php    Schema + ad-hoc migration runners
├── index.php, product.php, categories.php, services.php, about.php, contact.php
├── auth.php, login.php, register.php, logout.php, forgot_password.php, verify_otp.php, reset_password.php
├── cart.php, checkout.php, profile.php, submit_rfq.php
└── *.md                     RFQ_WORKFLOW_IMPLEMENTATION.md, ST implementation_plan.md, etc.
```

The `database_*.sql` files are layered: `database_complete_setup.sql` is the base schema, and the `database_update_*.sql` files are additive migrations (refunds, reviews, tracking, RFQ workflow, OTP, ShopAssist, warranty, etc.). Each has a corresponding `run_*_migration.php` runner.

---

## 3. Data Model

The schema is the spine of the system — most flows are just CRUD against these tables. Foreign keys are listed where they exist conceptually (the SQL doesn't enforce all of them, but the code assumes them).

### Identity & catalog
- **`users`** — `user_id` (PK), `name`, `email` (UNIQUE), `password` (bcrypt), `phone`, `role` (`Admin` | `Customer`, defaults to Customer), `profile_image`, `reset_otp`, `reset_otp_expiry`, `created_at`. Self-registration always creates `Customer`; admins are made by upgrading roles in `admin/users.php`.
- **`categories`** — `category_id`, `category_name`, `description`. The public site groups these into three buckets via slugs: `egg`, `slaughter`, `feeding` (mapped in [categories.php](categories.php)).
- **`products`** — `product_id`, `category_id` (FK), `product_name`, `model`, `machine_type`, `description` (rich HTML), `image`, `brochure`, `warranty_period`, `price`, `approximate_price`, `price_type` (`Fixed` | `RFQ_Only` | `Starting_From` | `Per_Bird`), `shipping_price`, `is_featured`, `is_hidden`, `parent_id`, `is_system`. `is_hidden=1` removes from public view without deleting; `is_featured=1` puts it on the homepage carousel.
- **`product_specs`** — `(product_id, spec_name, spec_value, sort_order)`. Dynamic key/value spec table; admin adds rows in the product editor.
- **`product_images`** — gallery: `(product_id, image_path, sort_order)`. Primary image lives on `products.image`; gallery prepends it.
- **`product_relations`** — `(primary_product_id, related_product_id, relation_type)` — drives "Related products" on product pages.
- **`product_reviews`** — `(product_id, user_id, order_id, rating 1-5, title, review_text, created_at)`. **UNIQUE (product, user)** — one review per buyer per product. Only allowed when the buyer has a delivered order containing the product (see `api/reviews.php`).

### Orders, payments, addresses
- **`orders`** — `order_id`, `user_id`, `order_date`, `order_status` (`RFQ`/`Pending`/`Paid`/`Cancelled`), `total_amount`, `shipping_address` (TEXT), `shipping_status` (`Pending`/`Processing`/`Shipped`/`Delivered`/`Cancelled`), `tracking_number`, `tracking_url`, `delivered_at` (set when admin marks delivered — anchors the refund window), `rfq_response_id` (FK, set when this order originated from an accepted quote), `cancellation_message`.
- **`order_items`** — `(order_id, product_id, quantity, unit_price, subtotal, rfq_response_id)`. The `rfq_response_id` per-line lets a single order mix RFQ and direct items in principle.
- **`payments`** — `(payment_id, order_id, user_id, amount, payment_method, payment_status: Pending|Success|Failed, stripe_payment_intent_id, payment_date)`. The Stripe PI ID is the join key to webhook events and refunds.
- **`user_addresses`** — saved shipping addresses: `(user_id, label, company, building, street, city, state, postal_code, country, is_default)`. First address auto-defaults; setting a new default clears the others atomically.

### RFQ (Request for Quote)
- **`rfqs`** — customer-submitted request: `(rfq_id, user_id, product_id, customer_name, email, phone, quantity, message, status: Pending|Responded|Accepted|Rejected|Closed, submitted_at)`.
- **`rfq_responses`** — admin's quote(s) against an RFQ: `(response_id, rfq_id, admin_id, quoted_price, shipping_cost, estimated_time, valid_until, notes, status: Pending|Accepted|Rejected|Expired, created_at)`. An RFQ can have multiple responses; the customer's `Accepted` one is what feeds checkout.

### Chat
- **`chat_sessions`** — `session_id` (string PK, e.g. `user_42_product_17` or `user_42_general`), `user_id`, `guest_name`, `last_updated`.
- **`chat_messages`** — `(message_id, session_id, product_id, sender_type: buyer|supplier, message, created_at)`. Polled by both sides every few seconds; no WebSocket.
- **`chat_leads`** — captured by ShopAssist from anonymous visitors: `(name, email, interest, status: New|Contacted|Ignored, created_at)`.

### Refunds
- **`refund_requests`** — `(refund_id, order_id, user_id, amount, reason, comment, status: Requested|Approved|Refunded|Rejected|Failed, requested_at, reviewed_at, reviewed_by, admin_notes, stripe_refund_id, stripe_error)`.
- **`refund_attachments`** — proof images: `(refund_id, file_path, original_name, mime_type, size_bytes)`. Max 5 files, JPEG/PNG/WEBP, 5 MB each.

### Service requests
- **`service_requests`** — installation/maintenance bookings: `(request_id, user_id, name, email, phone, service_type: Installation|Maintenance, equipment, location, message, status: New|In Review|Approved|Rejected|Scheduled|Contacted|Closed, admin_response, created_at)`.

---

## 4. Authentication & Sessions

All auth lives in [auth.php](auth.php) — a single sliding-panel page that handles both login and registration. `login.php` and `register.php` just redirect into it.

**Session keys set after login:**
```
$_SESSION['user_id', 'full_name', 'username', 'email', 'role', 'profile_image']
```

**Login flow** (`auth.php` POST `action=login`):
1. `SELECT user_id, name, password, role, profile_image FROM users WHERE email = ?`
2. `password_verify()` — on success, populate `$_SESSION` and call `session_regenerate_id(true)` to defeat session fixation.
3. Redirect: `Admin` → [admin/dashboard.php](admin/dashboard.php); `Customer` → [index.php](index.php) or a whitelisted `redirect` param.
4. The redirect param is parsed and rejected if it contains a `host` or `scheme` — open-redirect guard.

**Registration** validates name, phone regex `/^\+?[0-9\s\-()]{7,20}$/`, password ≥ 8 chars + confirm match, email format, and email uniqueness. The role is hardcoded to `Customer` — there's no way to self-register as Admin.

**Logout** ([logout.php](logout.php)) wipes the session, stashes a flash message, and redirects to `auth.php`.

**Password reset** uses OTP via PHPMailer/Gmail: `forgot_password.php` → email a 6-digit code (stored in `users.reset_otp` + `reset_otp_expiry`, 15-min window) → `verify_otp.php` → `reset_password.php`.

---

## 5. The Public Customer Journey

### 5.1 Browse → Product detail
- [index.php](index.php) is the homepage: hero video, three category cards (linking to `categories.php?category=egg|slaughter|feeding`), and a featured-products row pulled from `products WHERE is_featured=1 AND is_hidden=0`.
- [categories.php](categories.php) maps the slug to a `category_name`, queries `products WHERE category_id=? AND is_hidden=0`, and renders cards. It joins `product_reviews` for avg rating + count and renders the price label based on `price_type` (`Fixed`, `Starting_From`, `Per_Bird`, or `RFQ_Only` → "Request Quote").
- [product.php](product.php) loads everything for one product: main image + `product_images` gallery, `product_specs` (with legacy column fallback), `product_relations` for the related-products strip, aggregated review stats, and — critically — checks whether the logged-in user has an `Accepted` quote for this product (`SELECT response_id FROM rfq_responses JOIN rfqs WHERE user_id=? AND product_id=? AND status='Accepted'`). If yes, a **Buy Now** button appears next to or instead of the inquiry button.

### 5.2 Cart (only for Fixed-price products)

Cart lives entirely in `$_SESSION['cart']` as `[product_id => qty]`. Login is required for any cart operation.

[api/cart.php](api/cart.php) is a JSON endpoint with four actions:
- `add` — increments quantity
- `update` — sets quantity (0 removes)
- `remove` — deletes the key
- `count` (GET) — returns total item count for the header badge

[cart.php](cart.php) reads the session keys, fetches the matching products, computes per-line `subtotal = price * qty` and `shipping = shipping_price * qty`, and totals everything. The "Proceed to Checkout" button goes to `checkout.php?cart=1`.

### 5.3 Checkout

[checkout.php](checkout.php) handles **three distinct entry modes** off the query string:
1. `?id=<product_id>&qty=<qty>` — direct single-product buy
2. `?cart=1` — cart checkout (loops over `$_SESSION['cart']`)
3. `?response_id=<response_id>` — **RFQ checkout** (price locked to `rfq_responses.quoted_price`, qty locked to `rfqs.quantity`)

All three converge on the same address-selection + Stripe payment form. Saved addresses come from `user_addresses` via [api/addresses.php](api/addresses.php); the customer can pick one or add a new one inline.

### 5.4 Stripe payment

The card flow is a standard PaymentIntents pattern:

1. Customer clicks "Confirm & Pay". The JS ([assets/js/stripe_checkout.js](assets/js/stripe_checkout.js)) POSTs JSON to [api/create_payment_intent.php](api/create_payment_intent.php) with `{amount, currency, order_type, order_ref}`.
2. The endpoint enforces login + minimum 200 (MYR 2.00 — note: currency code is `myr` in code despite the SDG UI labels, worth flagging) and calls `\Stripe\PaymentIntent::create()` with `automatic_payment_methods` enabled and rich `metadata` (user_id, email, order_type, source='TICO System'). Returns `{clientSecret, paymentId}`.
3. The JS calls `stripe.confirmCardPayment(clientSecret, {...})` with the card element. Stripe handles 3DS if needed.
4. Stripe fires `payment_intent.succeeded` (or `.payment_failed`) to [api/webhook.php](api/webhook.php).
5. The webhook **must read raw body before any output**, verifies the `Stripe-Signature` header against `STRIPE_WEBHOOK_SECRET`, then:
   - On success: `UPDATE payments SET payment_status='Success' WHERE stripe_payment_intent_id=?` and `UPDATE orders SET order_status='Paid'` for the linked order.
   - On failure: marks the payment `Failed`.
   - On `charge.dispute.created`: logs (TODO: email admins).
   - Returns 200 OK.
6. Customer is redirected to [customer/order_success.php](customer/order_success.php).

### 5.5 Post-purchase
- [customer/my_orders.php](customer/my_orders.php) lists orders with status badges and per-order action buttons (Track, Receipt, Request Refund).
- [customer/track_order.php](customer/track_order.php) shows a visual timeline (Pending → Processing → Shipped → Delivered) using `orders.shipping_status`, plus tracking link if set.
- [customer/receipt.php](customer/receipt.php) is a printable invoice (triggers `window.print()`).
- [api/reviews.php](api/reviews.php) gates review submission on **(a)** not already reviewed and **(b)** has a delivered order containing the product.
- [api/refund_request.php](api/refund_request.php) enforces the 14-day window from `orders.delivered_at`, validates `reason` against a fixed allowlist (Damaged on arrival / Defective / Incorrect item / Not as described / Did not ship / Other), accepts up to 5 image attachments, and refuses if any non-Rejected refund already exists.

---

## 6. The RFQ Workflow (the system's distinctive feature)

This is documented in detail in [RFQ_WORKFLOW_IMPLEMENTATION.md](RFQ_WORKFLOW_IMPLEMENTATION.md). High-level state machine:

```
Customer submits RFQ ──► rfqs.status='Pending'
        │
        ▼
Admin sends quote in admin/rfq.php
   ──► INSERT rfq_responses (status='Pending')
   ──► UPDATE rfqs.status='Responded'
        │
        ▼
Customer views in customer/my_rfq.php
   ├── Accept ──► rfq_responses.status='Accepted'
   │              rfqs.status='Accepted'
   │              redirect to checkout.php?response_id=X
   │              ──► payment ──► order created
   │              ──► rfqs.status='Closed'
   │
   └── Reject ──► rfq_responses.status='Rejected'
                  rfqs stays 'Responded' (another quote can be sent)
```

### Submission
[submit_rfq.php](submit_rfq.php) is a JSON endpoint. Login is required. It validates `product_id`, `quantity`, `customer_name`, `email`, `phone`, `message`, then `INSERT INTO rfqs (...) VALUES (..., 'Pending')`. The customer sees a confirmation toast.

### Admin response
[admin/rfq.php](admin/rfq.php) lists all RFQs with status filter and a "View & Quote" modal. The modal shows customer details, the requested product, message, and **quote history** (any prior `rfq_responses` rows). The send-quote form fields: `quoted_price`, `shipping_cost`, `estimated_time` (e.g. "10-15 days"), `valid_until` (date picker), `notes`.

Submitting POSTs to [api/rfq_response_api.php](api/rfq_response_api.php) with `action=send_quote` — admin-only (`$_SESSION['role'] === 'Admin'`). It inserts the response and bumps `rfqs.status` to `Responded`.

Other admin actions on this endpoint:
- `update_quote_status` — change a response's status (Pending/Accepted/Rejected/Expired) and cascade to `rfqs.status`.

### Customer acceptance
[customer/my_rfq.php](customer/my_rfq.php) shows the user's RFQs grouped by status, with each linked `rfq_responses` row displayed (price, valid_until + expiry check, ETA, notes). The "Accept & Buy Now" button POSTs `action=accept_quote` — the API double-checks `rfq.user_id` matches the session user, sets statuses to `Accepted`, and returns `{checkout_url: '/checkout.php?response_id=X'}`.

### RFQ checkout
`checkout.php?response_id=X` is the third entry mode. It joins `rfq_responses → rfqs → products → categories` to load everything, **locks** price to `rfq_responses.quoted_price` (not `products.price`), locks quantity to `rfqs.quantity`, and pre-fills shipping from `rfq_responses.shipping_cost`. Payment goes through the same Stripe flow. On success, the order is created with `orders.rfq_response_id = X` and `order_items.rfq_response_id = X`, and the RFQ is closed.

### Buy-now shortcut
When a customer comes back to [product.php](product.php) for the same product and already has an `Accepted` quote, the page detects it (via the join described in §5.1) and surfaces a **Buy Now** button that jumps straight to `checkout.php?response_id=X`. This lets them re-purchase under the previously-negotiated quote without re-submitting an RFQ.

---

## 7. Chat System

Two completely separate chat systems, switched by `window.CHAT_MODE` set in the host page.

### 7.1 Human support — `CHAT_MODE='human'` (product.php and similar)

Client: [assets/js/chat_widget.js](assets/js/chat_widget.js) — floating widget bottom-right, polls every 3-5 seconds.

Endpoint: [api/chat_api.php](api/chat_api.php). Requires login.
- `POST action=send` — generates `session_id = "user_<uid>_product_<pid>"`, `INSERT IGNORE` into `chat_sessions`, INSERT into `chat_messages` with `sender_type='buyer'`, bumps `last_updated`.
- `GET action=get` — returns all messages for the session.

Admin side: [admin/chats.php](admin/chats.php) lists active sessions (last_updated DESC), shows the full conversation pane, and POSTs replies as `sender_type='supplier'`. There is no WebSocket — both sides poll. Page auto-refreshes via client-side `fetch()` every 4 seconds and compares innerHTML to decide whether to repaint.

### 7.2 ShopAssist AI bot — `CHAT_MODE='ai'` (services.php)

Endpoint: [api/shop_assist.php](api/shop_assist.php). No login required.

It's a **rule-based** state machine — no LLM call. State is held in `$_SESSION`:

- `chat` (default): keyword detection on the message.
  - Intent keywords (`buy`, `quote`, `contact`, `talk to sales`) → transition to `awaiting_name` and respond *"What's your name?"*.
  - FAQ keywords (`shipping`, `return`/`refund`, `payment`, `track`) → canned answer.
  - Fallback: search `products.product_name`/`description` LIKE for the message, return product summary if matched, else generic offer-to-help.
- `awaiting_name`: stash `$_SESSION['lead_data']['name']`, transition to `awaiting_email`.
- `awaiting_email`: validate with `FILTER_VALIDATE_EMAIL`; if good, stash and transition to `awaiting_interest`; else ask again.
- `awaiting_interest`: stash, `INSERT INTO chat_leads (name, email, interest, status='New')`, thank the user, return to `chat`.

The bot's tone and product knowledge come from [TICO_Chatbot_Training_Data.txt](TICO_Chatbot_Training_Data.txt) — note that this file is reference material for prompts, **not** auto-loaded at runtime. The bot's actual responses are hardcoded in `shop_assist.php`.

---

## 8. Admin Panel

All `admin/*.php` files start by checking `$_SESSION['role'] === 'Admin'` and redirecting to `auth.php` if not. Layout is Bootstrap 5.3 with a fixed 260px sidebar from [admin/includes/sidebar.php](admin/includes/sidebar.php) (sets `$current_page` per page for active highlighting), and [admin/includes/header.php](admin/includes/header.php) pulls in Chart.js + DataTables + Font Awesome. Theme color is TICO orange (`--admin-primary: #f57c00`).

| Page | What admins do here |
|---|---|
| [admin/dashboard.php](admin/dashboard.php) | KPIs: total products / customers / RFQs / revenue. 7-day sales line chart (Chart.js). Latest transactions + latest customers strips. |
| [admin/products.php](admin/products.php) | 4-step product editor (info → specs → pricing → media). Rebuilds `product_specs` and `product_relations` on save (DELETE-then-INSERT). Brochure upload to `assets/brochures/`, image upload to `images/products/`. Toggles for `is_featured` and `is_hidden`. Description uses Summernote with image upload via [admin/upload_description_image.php](admin/upload_description_image.php) (5MB cap, MIME-checked via `finfo`, random hex filename). |
| [admin/orders.php](admin/orders.php) | List orders; update `shipping_status` + `tracking_number` + `tracking_url`; cancel orders (sets `shipping_status='Cancelled'`, `order_status='Cancelled'`, stores `cancellation_message`). Marking `Delivered` sets `delivered_at = COALESCE(delivered_at, NOW())` — anchor for the refund window. |
| [admin/payments.php](admin/payments.php) | Read-only payment log with status filter. |
| [admin/rfq.php](admin/rfq.php) | RFQ list, status filter, modal for viewing customer details + quote history + sending a new quote. |
| [admin/refund_requests.php](admin/refund_requests.php) | Status-filter pills (All/Requested/Approved/Refunded/Rejected/Failed). Approve flow: if a `stripe_payment_intent_id` exists on the linked payment, calls `\Stripe\Refund::create(['payment_intent' => ..., ...])` — success stores `stripe_refund_id`, failure stores `stripe_error` and leaves status `Failed` (admin can retry). If no PI is on file, status goes to `Approved` and the admin must process out-of-band (bank wire, LC reversal), then click "Mark as Refunded" which appends `[Manual mark-as-refunded]` to `admin_notes` for the audit trail. |
| [admin/service_requests.php](admin/service_requests.php) | Approve/reject installation & maintenance requests with admin_response notes. |
| [admin/users.php](admin/users.php) | Search/list users, toggle role (Admin↔Customer), delete. Self-protection: you can't demote or delete yourself. |
| [admin/chats.php](admin/chats.php) | Active sessions list + conversation pane + reply form. 4-second polling. |
| [api/toggle_featured.php](api/toggle_featured.php) | Admin-only flip of `products.is_featured`. |

---

## 9. End-to-end flow walkthroughs (TL;DR for Cloud)

### A. Fixed-price purchase (the simple path)
1. Visitor lands on `index.php`, clicks a category card, then a product card.
2. `product.php` renders. They click "Add to Cart" — requires login, then POSTs to `api/cart.php?action=add`. `$_SESSION['cart'][pid] += qty`.
3. They open `cart.php`, adjust quantities, click "Proceed to Checkout".
4. `checkout.php?cart=1` shows address picker + Stripe Elements card form.
5. JS calls `api/create_payment_intent.php`, gets a clientSecret, calls `stripe.confirmCardPayment()`.
6. Stripe sends `payment_intent.succeeded` to `api/webhook.php` → payments + orders rows updated.
7. Customer lands on `customer/order_success.php`; later tracks via `customer/track_order.php`; after delivery can review (via `api/reviews.php`) or refund (via `api/refund_request.php`, 14-day window).

### B. RFQ purchase (the B2B path)
1. Product is `price_type='RFQ_Only'` — `product.php` shows "Send Inquiry" instead of "Add to Cart".
2. Customer submits the inquiry → `submit_rfq.php` → `rfqs` row, status `Pending`.
3. Admin opens `admin/rfq.php`, fills the quote modal, submits → `api/rfq_response_api.php?action=send_quote` → `rfq_responses` row, `rfqs.status='Responded'`.
4. Customer opens `customer/my_rfq.php`, sees the quote, clicks Accept → `api/rfq_response_api.php?action=accept_quote` → both statuses `Accepted`, redirect to `checkout.php?response_id=X`.
5. Checkout locks price to `quoted_price`, quantity to RFQ quantity. Stripe flow as above.
6. Order is created with `rfq_response_id` set on the order and its items. `rfqs.status='Closed'`.

### C. Refund
1. Customer opens `customer/my_orders.php`, clicks "Request Refund" on a delivered order.
2. Modal POSTs to `api/refund_request.php` with reason (from allowlist), optional comment, up to 5 attachments.
3. Endpoint validates ownership, 14-day window from `delivered_at`, no existing non-Rejected refund, then INSERTs `refund_requests` + `refund_attachments`.
4. Admin sees it in `admin/refund_requests.php`. Approve → if PI on file, Stripe refund is called inline; otherwise marked `Approved` for manual processing.
5. On Stripe success → `Refunded`; on Stripe failure → `Failed` with `stripe_error`. Customer sees status update in their profile.

### D. ShopAssist lead capture
1. Anonymous visitor opens chat on `services.php`. Bot greets.
2. Visitor mentions "I want to buy" or "get a quote". State machine transitions to `awaiting_name`.
3. Bot collects name → email (validated) → interest.
4. Row inserted into `chat_leads` for sales follow-up. Bot resumes normal FAQ mode.

---

## 10. Things Cloud should know going in (gotchas & conventions)

- **Currency mismatch**: UI labels everything as SDG, but `api/create_payment_intent.php` passes `currency: 'myr'`. Either a leftover from a template or intentional (Stripe SDG support is limited). Verify before changing pricing logic.
- **Session-only cart**: nothing in the DB. Logging out empties the cart; cross-device cart doesn't exist.
- **No CSRF tokens** on most form posts — relies on session cookie + same-origin. Worth flagging if hardening is on the agenda.
- **Polling chats**, not WebSocket. Cheap, simple, scales fine at the current load.
- **Migrations are additive**: never edit `database_complete_setup.sql` to add a column — add a new `database_update_*.sql` + `run_*_migration.php` to match the pattern.
- **DELETE-then-INSERT for specs/relations**: editing a product wipes its `product_specs` and `product_relations` and rebuilds. Don't assume IDs are stable across edits.
- **Open-redirect guard in `auth.php`** uses host/scheme parsing — be careful refactoring it.
- **Webhook raw-body rule**: `api/webhook.php` must read `php://input` before *any* output (including a stray `var_dump` or whitespace before `<?php`) or signature verification fails.
- **`delivered_at` is the refund anchor** — never reset it. The admin `update_shipping` flow uses `COALESCE(delivered_at, NOW())` precisely to prevent that.
- **One review per user per product** is enforced by a UNIQUE key — handle duplicate-key errors on submission.
- **`TICO_Chatbot_Training_Data.txt` is reference, not runtime** — ShopAssist responses are hardcoded in `shop_assist.php`. Updating the txt file changes nothing at runtime.
- **`.env` contains test Stripe keys committed to the repo state**. For real deployment, rotate them.

---

## 11. Pointer index — where to look

| If Cloud needs to… | Read… |
|---|---|
| Understand the schema | [database_complete_setup.sql](database_complete_setup.sql) + all `database_update_*.sql` |
| Trace a customer purchase | [product.php](product.php) → [api/cart.php](api/cart.php) → [cart.php](cart.php) → [checkout.php](checkout.php) → [api/create_payment_intent.php](api/create_payment_intent.php) → [api/webhook.php](api/webhook.php) → [customer/order_success.php](customer/order_success.php) |
| Trace an RFQ end-to-end | [submit_rfq.php](submit_rfq.php) → [admin/rfq.php](admin/rfq.php) → [api/rfq_response_api.php](api/rfq_response_api.php) → [customer/my_rfq.php](customer/my_rfq.php) → [checkout.php](checkout.php) (response_id mode) |
| Understand the RFQ design intent | [RFQ_WORKFLOW_IMPLEMENTATION.md](RFQ_WORKFLOW_IMPLEMENTATION.md) |
| Understand the tracking design intent | [ST implementation_plan.md](ST%20implementation_plan.md) |
| Handle auth questions | [auth.php](auth.php), [logout.php](logout.php), [forgot_password.php](forgot_password.php), [verify_otp.php](verify_otp.php), [reset_password.php](reset_password.php) |
| Touch payments / refunds | [config/stripe.php](config/stripe.php), [api/create_payment_intent.php](api/create_payment_intent.php), [api/webhook.php](api/webhook.php), [api/refund_request.php](api/refund_request.php), [admin/refund_requests.php](admin/refund_requests.php) |
| Modify the chatbot | [api/shop_assist.php](api/shop_assist.php) (rules), [api/chat_api.php](api/chat_api.php) (human chat), [assets/js/chat_widget.js](assets/js/chat_widget.js), [admin/chats.php](admin/chats.php) |
| Find admin entry points | [admin/dashboard.php](admin/dashboard.php), [admin/includes/sidebar.php](admin/includes/sidebar.php) |

---

## Verification (how Cloud can sanity-check this document)

If Cloud wants to verify a claim:
- Schema claims → open the matching `database_*.sql` file and grep for the table.
- Flow claims → start at the entry point file in §11 and follow the actual code path.
- State machine claims (RFQ statuses, refund statuses) → search for the literal status string (e.g. `'Responded'`, `'Refunded'`) across the codebase to confirm every transition is in one of the files listed.
- For runtime testing, XAMPP must be running with MySQL on **port 3307**; the `.env` Stripe keys are test-mode so card `4242 4242 4242 4242` will work in checkout.
