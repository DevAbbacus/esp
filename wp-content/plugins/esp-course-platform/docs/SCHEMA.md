# Data model

Content lives in WordPress posts: `cp_video` (private), `cp_package` (public, `/package/<slug>`), and the taxonomies `cp_video_category` and `cp_video_tag`.

| Meta | Meaning |
|---|---|
| `_cp_price_minor`, `_cp_sale_price_minor`, `_cp_currency`, `_cp_tax_class` | Package price (integer minor units) |
| `_cp_duration_value`, `_cp_duration_unit` | Access period (days/months/years) |
| `_cp_visibility` | public / hidden / closed |
| `_cp_duration_s`, `_cp_captions`, `_cp_instructor` | Video |

Custom tables (`{prefix}cp_*`, InnoDB, UTC datetimes, money in integer minor units, tax rates in ppm):

| Table | Purpose / key constraints |
|---|---|
| `video_assets` | One row per uploaded file. `uuid` unique; `is_current` marks the playing version (a replacement switches atomically) |
| `package_videos` | Many-to-many mapping; unique `(package_id, video_id)`, `position` |
| `orders` | `number` unique, `paypal_order_id` unique, totals, `tax_snapshot`, `billing`, `flags`, `paypal_env` |
| `order_items` | Package title, price and duration snapshot |
| `order_taxes` | Tax components applied (label, jurisdiction, rate, base, amount) |
| `payments` | Verified captures; `capture_id` unique |
| `payment_events` | Webhook log; `event_id` unique (dedupe) |
| `entitlements` | Access periods; `order_item_id` unique; `source` paid/complimentary; stacked `starts_at`/`expires_at` |
| `playback_sessions` | Stream sessions, heartbeat, hashed IP/UA, end reason |
| `watch_progress` | Unique `(user_id, video_id)` |
| `invoices` / `invoice_items` | Immutable; `number` unique, `order_id` unique, frozen JSON `snapshot`, PDF path |
| `credit_notes` | One per refund (`refund_id` unique), proportional tax |
| `refunds` | `provider_refund_id` unique; refund or reversal |
| `tax_rules` | class, country, region, rate_ppm, priority, exemption, effective dates |
| `jobs` | Queue with lease, attempts and backoff |
| `email_logs` | `dedupe_key` unique (each email sent once) |
| `audit_logs` | Who did what; secrets scrubbed |
| `locks`, `sequences` | Portable mutex and gap-free counters (invoice numbers) |

Retention (daily cron): playback sessions after 90 days, finished jobs after 30 days, expired locks. Orders, invoices, refunds and audit logs are kept indefinitely; set your legal retention policy.
