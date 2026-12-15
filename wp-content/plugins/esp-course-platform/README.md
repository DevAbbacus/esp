# ESP Course Platform

A WordPress plugin for selling **video packages**. Customers pay once with PayPal and get access for a set time (for example 6 months or 1 year). Videos are stored privately, converted to encrypted streams, and can only be watched by logged-in customers with active access.

- Server preparation and every setting: see **[SETTINGS-AND-CPANEL-SETUP.md](SETTINGS-AND-CPANEL-SETUP.md)**.
- Web server: protected video delivery works with **NGINX** (`auth_request`), **Apache 2 with mod_xsendfile**, or **PHP** for shared hosting where only `.htaccess` can be changed (setup guide, Part H). Choose in **Streaming & Security → Media delivery method**.
- More detail: the `docs/` folder (PayPal, security tests, REST API, database schema).

---

## Contents
1. [How it fits together](#1-how-it-fits-together)
2. [Install](#2-install)
3. [Video categories](#3-video-categories)
4. [Upload and manage videos](#4-upload-and-manage-videos)
5. [Create packages](#5-create-packages)
6. [Customers and access](#6-customers-and-access)
7. [Orders, payments, invoices, refunds](#7-orders-payments-invoices-refunds)
8. [Reports, sessions and audit log](#8-reports-sessions-and-audit-log)
9. [What customers see (front-end pages)](#9-what-customers-see-front-end-pages)
10. [Header account icon](#10-header-account-icon)
11. [Shortcodes and template overrides](#11-shortcodes-and-template-overrides)
12. [WP-CLI commands](#12-wp-cli-commands)
13. [Demo content (seeder)](#13-demo-content-seeder)
14. [Roles and permissions](#14-roles-and-permissions)
15. [Troubleshooting](#15-troubleshooting)
16. [Languages (Polylang)](#16-languages-polylang)

---

## 1. How it fits together

```
Video category ─┐
                ├─> Video (lesson) ──┐
Video tag ──────┘                    ├─> Package (price + access period) ─> Customer buys with PayPal
                                     │                                      └─> Access (entitlement) until a date
           one video can be in many packages
```

- **Video**: one lesson. You upload the file, and the background worker converts it to encrypted HLS in qualities up to the source resolution (1080p, 720p, 480p, 360p) and makes thumbnails.
- **Category / tag**: organise videos. Categories also become the **Topic** filter on the packages page.
- **Package**: what customers buy. It has a price, an access period and a list of videos.
- **Access (entitlement)**: created automatically when a payment is confirmed, or granted by hand. Buying the same package again **extends** access from the current end date.

All admin screens are under **WordPress admin → Course Platform**.

---

## 2. Install

1. **Plugins → Add New → Upload Plugin** → choose `esp-course-platform.zip` → **Activate**.
2. Activation creates:
   - database tables (`wp_cp_*`), roles and capabilities;
   - the private storage folder;
   - five pages: **Video Packages** `/video-packages/`, **Checkout** `/checkout/`, **Payment** `/payment/`, **My Courses** `/my-courses/`, **Watch** `/watch/`. Existing pages with those addresses are never overwritten;
   - scheduled tasks.
3. Complete the server setup and settings in **[SETTINGS-AND-CPANEL-SETUP.md](SETTINGS-AND-CPANEL-SETUP.md)**.
4. Open **Course Platform → System Status**. Fix every item marked **Blocks production** before taking real payments.

> Add **Video Packages** and **My Courses** to your menu in **Appearance → Menus** if you want them in the navigation. Logged-in users also get an account icon in the header automatically (see [section 10](#10-header-account-icon)).

---

## 3. Video categories

Categories group lessons (for example *Fundamentals*, *Spine techniques*, *Ultrasound guidance*). They appear as the **Topic** filter on `/video-packages/`, and as a label on each package card.

### Create a category
1. Go to **Course Platform → Categories**.
2. Fill in **Name** (for example `Spine techniques`).
3. **Slug** is optional. It is created from the name and used in filter links such as `?cp_topic=spine-techniques`.
4. **Parent category** is optional. Categories can be nested, for example *Anatomy → Spine*.
5. **Description** is optional, for internal use.
6. Click **Add New Video category**.

### Assign categories to a video
- Open a video (**Course Platform → Video Library → Edit**) and tick categories in the **Video categories** box on the right, then **Update**.
- Or, in the Video Library list, use **Quick Edit** or **Bulk actions → Edit** to set categories for several videos at once.

### Edit, rename or delete
- **Course Platform → Categories** → hover a category → **Edit** / **Delete**.
- Deleting a category does **not** delete its videos. They just lose that label.
- A topic only shows in the front-end filter when at least one **published** package contains a video in that category.

### Tags (optional)
Video tags are free keywords, managed from the video edit screen (**Video tags** box). They are for admin searching only and are not shown to customers.

---

## 4. Upload and manage videos

### Upload
1. **Course Platform → Upload Videos**.
2. Drag files onto the drop zone, or click to choose them. Allowed by default: MP4, MOV, M4V, WEBM, MKV (change in **Streaming & Security → Allowed video types**), up to the size set in **Streaming & Security → Maximum upload**. The default is 4 GB.
3. Files upload in chunks straight into **private storage**, never into the Media Library. If the connection drops, the uploader retries and continues from the last chunk the server received. Keep the tab open until it finishes.
4. Each upload creates a **draft video** and queues it for processing. Status goes **Queued → Processing → Ready**, or **Failed** with the reason.

> Processing needs the background worker (FFmpeg) running on the server. See the setup guide. Without it, videos stay **Queued**.
>
> **No FFmpeg on your server?** Turn on **Streaming & Security → Basic hosting (no FFmpeg)**. Uploads are then **Ready** straight away and play the original file. Upload MP4 (H.264) or WebM, and set a Featured Image as the thumbnail. Details: setup guide, Part G.

### Edit a video
**Course Platform → Video Library** → click a title.

| Box | What it does |
|---|---|
| Title / description | Shown on the watch page. The excerpt is used as a short summary. |
| **Video file and processing** | Status, duration and qualities. **Replace video** uploads a new source: the old version keeps playing until the new one is ready. **Retry** re-runs a failed job. |
| **Thumbnail** | Pick one of the generated frames, or upload your own image. It becomes the featured image. |
| **Captions (WebVTT)** | Upload `.vtt` subtitle files per language. |
| **Details** | Instructor name, shown as "With Dr …" on the watch page. |
| **In packages** | Which packages include this video (read-only). Add or remove videos from the package screen. |
| **Video categories / tags** | See [section 3](#3-video-categories). |

When the video is **Ready**, click **Publish**. Only published, ready videos can be watched.

### Delete a video
Move to **Trash** shows a warning if the video belongs to packages. Deleting permanently also removes its private files (source, HLS and key) and removes it from all packages.

---

## 5. Create packages

1. **Course Platform → Packages → Add New**.
2. **Title** and **description**: shown on the package page. The **excerpt** is the short text on the package card (3 lines).
3. **Featured image**: the card and package page image. If empty, the first video's thumbnail is used.
4. **Price and access** box:
   | Field | Notes |
   |---|---|
   | Price | Required, above zero. For example `149` or `149.00`. Use a dot or a comma for decimals, with no thousands separators. |
   | Sale price | Optional. It must be lower than the price. The card shows the old price crossed out and a **Sale** badge. |
   | Currency | Defaults to **General Settings → Default currency**. |
   | Tax class | Matches a class in **Tax Settings**. Default `standard`. |
   | Access period | Number + days / months / years, counted from the payment date (UTC). Renewals stack on top of active access. |
   | Visibility | **Listed and for sale**, **Hidden (direct link only)** for private offers or workshops, or **Not for sale** (existing buyers keep access). |
5. **Videos in this package** box: search the library, click **Add**, then drag to reorder. The order is the lesson order in the playlist. The total running time updates as you go.
6. **Publish**.

Tips:
- One video can be in many packages, for example a "Complete course" package containing everything.
- Changing a package's video list applies to **existing buyers** too: they see the current list. You are warned before saving.
- **Packages** list columns show price, access period, number of videos, active customers and visibility.
- Use **Page attributes → Order** to control the "Recommended" order on `/video-packages/`.

---

## 6. Customers and access

| Screen | Use it to |
|---|---|
| **Customers** | Search customers and see their packages, orders and access. |
| **Customer Access** | Every access record. **Grant complimentary access** (choose a user, package and period), **Extend**, **Revoke** or **Restore**. Each action asks for a reason and is logged. |

Customers create their own account at checkout or on `/my-courses/`. Registration can be switched off in **General Settings**.

---

## 7. Orders, payments, invoices, refunds

| Screen | Notes |
|---|---|
| **Orders** | Every checkout attempt with its status (pending, paid, refunded…). Open one to see items, tax, PayPal IDs and history, to **reconcile** with PayPal, or to issue a refund. |
| **Payments** | PayPal captures as reported by PayPal. |
| **Invoices** | Invoices and credit notes (PDF). **Download**, **Regenerate PDF** or **Resend** by email. Numbers are sequential and never reused. |
| **Refunds** | Full or partial refunds sent through PayPal. A full refund removes access, and a credit note is issued automatically. |

Payments are confirmed on the server with PayPal before access is given. The PayPal webhook and a check every 5 minutes catch anything the browser missed.

---

## 8. Reports, sessions and audit log

- **Reports**: revenue, tax, refunds, package sales, customers, viewing and suspicious activity, each exportable to CSV.
- **Playback Sessions**: who is watching now, and recent sessions. Filter **Suspicious** to find accounts streaming from many places. The limit of streams at the same time per account is set in **Streaming & Security**.
- **Audit Logs**: every admin action (grants, refunds, setting changes, exports) with user, time and details.
- **System Status**: readiness checks (HTTPS, database, FFmpeg, worker, storage, PayPal, tax, invoices, media delivery) and the background job queue.

---

## 9. What customers see (front-end pages)

| URL | Page |
|---|---|
| `/video-packages/` | Catalogue: search, **Topic** (categories), **Access length**, **Sort**, pagination (6 per page). |
| `/package/<slug>/` | Package details: lesson list, total time, price, **Buy** button. |
| `/checkout/?package=<id>` | Log in or register, billing details, live tax and total, PayPal or card buttons. |
| `/payment/` | Payment result, then a link to the customer's courses. |
| `/my-courses/` | Dashboard: summary, **Continue watching**, packages with progress and expiry, **Orders**, **Invoices** (PDF download), **Profile**. Shows the log in / create account card when logged out. |
| `/watch/?video=<id>` | Player with quality and speed controls, Previous and Next buttons, lesson list with progress, and a moving watermark with the customer's details. |

Customers get emails for purchase (with the invoice PDF), expiry reminders and refunds. Set these up in **Email Settings**.

---

## 10. Header account icon

The plugin adds a round **user icon** at the end of the theme's **Primary** menu. It doesn't change the theme.

- **Logged out**: the icon opens `/my-courses/`, which shows log in / create account.
- **Logged in**: clicking it opens the dashboard. Hovering shows the user's name with **My courses, Orders, Invoices, Profile, Course admin** (admins only) and **Log out**.

To turn it off, add this to a small custom plugin or `functions.php`:
```php
add_filter( 'espcp_header_account_icon', '__return_false' );
```

---

## 11. Shortcodes and template overrides

| Shortcode | Output |
|---|---|
| `[cp_packages per_page="6"]` | Package catalogue with filters and pagination |
| `[cp_package id="123"]` | One package's details and buy box |
| `[cp_checkout]` | Checkout (reads `?package=`) |
| `[cp_checkout_result]` | Payment result |
| `[cp_dashboard]` | Customer dashboard |
| `[cp_player]` | Video player (reads `?video=`) |
| `[cp_account]` | Log in / register card |

To change the markup, copy a file from `templates/` to `wp-content/themes/<your-theme>/course-platform/<same-name>.php` and edit the copy. Styles live in `assets/css/front.css` and use the theme's `--esp-*` colour variables when they are present.

---

## 12. WP-CLI commands

Run these from the WordPress folder over SSH (prefix `studio` on WordPress Studio).

| Command | Purpose |
|---|---|
| `wp course-platform worker --once` | Process queued videos and background jobs once (use from cron). |
| `wp course-platform worker --max-runtime=3300` | Keep processing for up to 55 minutes (systemd). |
| `wp course-platform run-jobs` | Send pending emails and build PDFs now. |
| `wp course-platform reconcile` | Re-check unfinished PayPal orders. |
| `wp course-platform reminders` | Send expiry reminders now. |
| `wp course-platform status` | Readiness checks (exit code 1 if something blocks production). |
| `wp course-platform basic-hosting on\|off` | **Basic hosting (no FFmpeg)**: play original MP4 files through PHP. See the setup guide, Part G. |
| `wp course-platform convert-originals` | After FFmpeg is installed: convert videos uploaded in Basic hosting to encrypted HLS. |
| `wp course-platform dev-media on\|off` | **Local development only**: serve media through PHP when there is no NGINX. |
| `wp course-platform seed [--customers]` | Demo content (see below). |
| `wp course-platform seed --reset --yes` | Remove all demo content. |

---

## 13. Demo content (seeder)

For local or staging sites only:
```bash
wp course-platform seed --customers
```
It creates 6 categories, 15 short generated lessons (processed through the real pipeline), 7 packages and 3 demo customers (`demo-student-1..3`). It is safe to run again. Remove everything with `wp course-platform seed --reset --yes`. Options: `--skip-media` creates posts and packages only, and `--skip-transcode` queues the videos for the worker instead of processing them immediately.

---

## 14. Roles and permissions

Capabilities (Administrators get all of them on activation):

| Capability | Allows |
|---|---|
| `cp_manage_courses` | Videos, categories, uploads, packages |
| `cp_manage_customers` | Customers, access grants, playback sessions |
| `cp_view_finance` | Orders, payments, invoices, refunds list, reports |
| `cp_manage_finance` | Issue refunds; tax, invoice and PayPal settings |
| `cp_manage_settings` | Streaming, email, general settings, audit log, system status |

Give staff only what they need, using a role editor plugin.

---

## 15. Troubleshooting

| Problem | Check |
|---|---|
| Video stays **Queued** | The worker is not running. Check the cron job and **System Status → Video worker heartbeat**. Run `wp course-platform worker --once` by hand to see errors. |
| Video **Failed** | Open the video: the processing box shows the FFmpeg error. Check the FFmpeg path, timeout and disk space, then **Retry**. |
| Player says "Playback stopped" or shows 401/403 | Media delivery isn't set up (NGINX rule, Part B9; Apache X-Sendfile, Part F; or PHP delivery, Part H of the setup guide), or the site isn't on HTTPS. |
| Checkout: "Payment could not be started" | PayPal credentials. Paste only the value into each field. When logged in as an admin, the error shows the cause, and it is also recorded in **Audit Logs** (`checkout_start_failed`). |
| Paid but no access | **Orders → open order → Reconcile**. The 5-minute check also fixes this automatically. |
| No emails | Configure SMTP (for example the WP Mail SMTP plugin) and use **Email Settings → Send test email to me**. |
| Styles look wrong after an update | Hard refresh. Asset URLs change automatically when files change. |

---

## 16. Languages (Polylang)

With Polylang or Polylang Pro and two or more languages, every part of the course platform can be managed per language. A language added later in **Languages** shows up everywhere below without any code change.

**Packages and videos.** Each package and video stays **one** item. The price, the video list, purchases and access are shared by every language. The normal title and text fields are the default language (English). Below them, a **Translations** box has a section for each other language with *Title*, *Short description* and *Description*. Anything left empty shows the default language. The list screens show a **Languages** column (for example `EN · IT ✓`).
> The plugin removes *Packages* and *Videos* from Polylang's translatable types on purpose. Polylang copies would split prices, video lists and customer access.

**Video categories and tags.** Edit a category: there is a *Name* and *Description* field for each language.

**Pages.** The plugin creates a copy of *Video Packages, Checkout, Payment, My Courses* and *Watch* in each language, with the same shortcode, linked as translations. This happens when an admin opens the dashboard and again when a language is added. Rename or translate the titles in **Pages**, and add the Italian pages to the Italian menu. Links inside the plugin always stay in the visitor's language. In other languages, a package opens on that language's packages page (`/it/video-packages/?package=slug`).

**Labels** (login, register, plans, checkout, dashboard, player, emails, invoice PDF): go to **Languages → Translations** and filter the group **ESP Course Platform**. The invoice *Footer* and *Terms* settings are listed there too, in the group "ESP Course Platform – settings".

**Emails and invoices** use the language the customer last used on the site (saved when they register, check out or visit while logged in).

