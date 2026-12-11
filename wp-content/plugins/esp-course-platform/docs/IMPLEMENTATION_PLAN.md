# ESP Course Platform — Discovery and Implementation Plan

Spec: `DOCS/CLAUDE_DEVELOPMENT_PROMPT.md`, `DOCS/IMPLEMENTATION_FLOW.md`. Phase 1 only. Phase 2 is interfaces only.

## 1. Discovery (local, 9 Dec 2026)

| Item | Finding | Status |
|---|---|---|
| WordPress | 7.1.5 (WordPress Studio, `~/Studio/my-wordpress-website`, http://localhost:8881) | OK |
| PHP | 8.3 (site), 8.4 CLI bundled with Studio; openssl, mbstring, gd, fileinfo, proc_open, exec available | OK |
| Database | Studio uses SQLite through `sqlite-database-integration` (MySQL emulation). Production must be MySQL/MariaDB InnoDB | Local OK, prod to verify |
| Theme | `esp-theme` (custom, SCF blocks). **Not modified**: plugin ships its own CSS/JS and reads the theme's CSS variables (`--esp-navy`, `--esp-font` …) with fallbacks | OK |
| Plugins | Contact Form 7, Secure Custom Fields. No commerce plugin → no checkout conflicts | OK |
| FFmpeg / ffprobe | `/opt/homebrew/bin/ffmpeg` 7.1.1, callable from PHP CLI | OK locally |
| Private storage | PHP can write outside the site root (`~/Studio/esp-cp-private`) | OK locally |
| Web server | Studio's built-in PHP server: no NGINX, no `auth_request` | **Blocked locally** → dev media gateway (Node) emulates it; NGINX config shipped for production |
| HTTPS | Local is HTTP (localhost is a secure context for cookies) | Prod must be HTTPS |
| SMTP | No SMTP plugin; `wp_mail` uses PHP mail | **Prod blocker**: install a free SMTP plugin or configure host SMTP |
| Composer | Not installed globally; used `composer.phar` (signature-verified) with the bundled PHP | OK |
| Production host (esp.mintbig.com) | Not inspected (no SSH access given). Unknown: SSH, FFmpeg, NGINX, private dir, worker, CPU/RAM, bandwidth | **Production blocked until verified** |

Bandwidth note: 3 Mbps × 100 concurrent viewers ≈ 300 Mbps before overhead.

## 2. Plugin structure

```
esp-course-platform/
  esp-course-platform.php      bootstrap, constants, activation/deactivation
  uninstall.php                destructive uninstall only if "delete data" setting is on
  composer.json / .lock        dompdf/dompdf (LGPL-2.1)
  src/                         PSR-4 ESP\CoursePlatform\
    Plugin.php                 service wiring
    Support/                   Schema, Migrations, Roles, Settings, Money, Dates, Lock, Audit, Storage, Token, RateLimit, Csv
    Media/                     VideoType, Uploads, Jobs, Worker (FFmpeg), Captions, Thumbnails
    Access/                    Packages, PackageVideos, Entitlements, Playback
    Payments/                  PayPalClient, Checkout, Webhooks, Refunds, Reconciler
    Billing/                   Tax, Orders, Invoices, InvoicePdf, CreditNotes
    Api/                       RestController (course-platform/v1)
    Admin/                     Menu, ListTable, pages per module, Settings pages, SystemStatus
    Frontend/                  Shortcodes, Templates, Assets, Account
    Notifications/             Emails, Reminders
    Contracts/                 Phase-2 adapter interfaces
    Cli/                       `wp course-platform worker|reconcile|status`
  templates/                   overridable from a theme via course-platform/<file>.php
  assets/                      admin + front CSS/JS, vendor/hls.js (Apache-2.0)
  gateway/                     auth.php (NGINX auth_request target, no WP bootstrap), dev-gateway.js
  deploy/                      nginx.conf example, systemd/cron worker, env example
  docs/                        this plan, schema, REST API, setup and guides, test results
  tests/                       test runner (unit + integration)
```

Prefixes: PHP namespace `ESP\CoursePlatform`, options `espcp_*`, tables `{$wpdb->prefix}cp_*`, capabilities `cp_*`, REST `course-platform/v1`, text domain `esp-course-platform`.

## 3. Data schema (custom tables, schema version in `espcp_db_version`)

Content: CPT `cp_video` (private, not public, no REST), taxonomies `cp_video_category`, `cp_video_tag`; CPT `cp_package` (public pages, no REST).

| Table | Purpose / key constraints |
|---|---|
| cp_video_assets | one row per processed source; uuid storage name, status queued/processing/ready/failed, duration, dims, renditions; video_id ≠ storage id |
| cp_package_videos | package_id, video_id, position; UNIQUE(package_id, video_id) |
| cp_orders | number UNIQUE, user_id, status, currency, subtotal/tax/total minor units, billing + tax snapshot JSON, paypal_order_id UNIQUE |
| cp_order_items | package snapshot: title, unit price, duration value/unit |
| cp_payments | capture_id UNIQUE, amount, currency, status, payee |
| cp_payment_events | webhook event_id UNIQUE, type, verified, processed_at |
| cp_entitlements | user, package, order_item (nullable), source paid/complimentary, starts_at/expires_at UTC, status active/revoked/refunded |
| cp_playback_sessions | uuid, user, video, entitlement, heartbeat, status |
| cp_watch_progress | UNIQUE(user_id, video_id) |
| cp_invoices / cp_invoice_items | number UNIQUE, immutable snapshot JSON, pdf path (private) |
| cp_tax_rules | label, class, country, region, rate (ppm), effective from/to, priority |
| cp_order_taxes | tax components snapshot per order |
| cp_refunds | paypal refund_id UNIQUE, amount, full/partial |
| cp_credit_notes | number UNIQUE, snapshot, pdf |
| cp_jobs | background queue (transcode, pdf, email), attempts, locked_until |
| cp_email_logs | UNIQUE(dedupe_key) to stop duplicate notifications |
| cp_audit_logs | actor, action, object, details (no secrets) |
| cp_locks / cp_sequences | portable advisory locks and atomic invoice counters |

Money is stored as integer minor units, tax rates as integer parts per million. All timestamps are UTC `DATETIME`.

## 4. Key decisions and assumptions

1. **Payment**: PayPal Orders v2 over `wp_remote_*` (no SDK dependency). Server creates and captures; webhooks verified with PayPal's `verify-webhook-signature`. Sandbox default; live needs explicit approval.
2. **Entitlements**: one row per purchase. A renewal while active creates a row starting at the current expiry (stacking), so refunding one purchase never touches another. Access = any active row covering *now* (checked live on every playback, refresh and heartbeat).
3. **Calendar maths**: months/years add calendar months in UTC with end-of-month clamping (31 Jan + 1 month = 28/29 Feb).
4. **Content-change policy (default, needs client approval)**: buyers see the package's *current* video list. Admin is warned when changing a package with active customers.
5. **Partial refund policy**: setting; default *keep access*. Full refund / reversal revokes that purchase's entitlement. Disputes: flag + audit, no automatic revoke (setting).
6. **Playback authorisation**: signed HMAC-SHA256 token (default 300 s, never beyond entitlement expiry), bound to the asset and playback session, carried in an HttpOnly cookie scoped to `/cp-media/<asset>/`. Works for HLS.js and Safari native HLS without URL rewriting and keeps tokens out of URLs/logs. The web server validates the cookie on every manifest, segment, caption and key request via `auth_request` → `gateway/auth.php` (no WordPress load). PHP never streams media bytes.
7. **Encryption**: AES-128 HLS with a random key and IV per asset; key stored in `private/keys/`, served only through the gateway. **This is not DRM**; authorised viewers can still capture video.
8. **Processing**: `wp course-platform worker` (system cron/systemd), never in a web request. Arguments passed as arrays to `proc_open` (no shell). Output written to a temp dir and renamed atomically.
9. **Thumbnails**: worker extracts 5 candidates (private); the chosen one is copied to the Media Library as the video's featured image (thumbnails are not secret). Custom upload supported.
10. **Tax**: no default rate, no assumed country. Rules are configured by the admin; inclusive/exclusive mode; multiple components; rounding half-up per component. Exemption by tax ID is optional and **not validated online** (VIES is out of scope) → admin review.
11. **Invoices**: numbers allocated under a lock from `cp_sequences`; snapshot frozen at payment; PDF via Dompdf in private storage; owner/admin-only download; credit notes on refunds.
12. **Local media delivery**: `gateway/dev-gateway.js` (Node, dev only) performs the same checks as NGINX + auth.php. It must never be used in production.

## 5. Milestones

1. Foundation: bootstrap, migrations, roles/caps, settings, locks, audit.
2. Video library, chunked private upload, job queue, FFmpeg worker, thumbnails, captions.
3. Packages + mapping UI; tax engine; orders; PayPal create/capture/webhooks/refunds/reconcile; entitlements; invoices/credit notes.
4. Playback API, tokens, sessions, heartbeat, progress; gateway (auth.php + NGINX config + dev gateway).
5. Front end: package list/detail, login/register, checkout, success/failure, dashboard, player, orders/invoices, profile.
6. Admin modules (list tables), emails + reminders, reports + CSV, audit log viewer, system status.
7. Tests, docs, ZIP.

## 6. Out of scope / Phase 2 (interfaces only)

Cloudflare Stream/Mux, DRM, PayPal subscriptions/advanced cards, automated tax, transactional email service, cloud storage/CDN. Interfaces live in `src/Contracts`.
