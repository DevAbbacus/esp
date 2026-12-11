# ESP Course Platform — Setup

## Requirements
| Item | Required | Notes |
|---|---|---|
| WordPress | 6.4+ | Tested on 7.1.5 |
| PHP | 8.1+ | `sodium`, `openssl`, `mbstring`, `dom`, `gd` (PDF logos), `proc_open` for the worker CLI |
| Database | MySQL 8 / MariaDB 10.6 (InnoDB) | SQLite works for local dev only |
| Web server | NGINX with `auth_request`, or Apache 2 with `mod_xsendfile` | Required for protected streaming. See `SETTINGS-AND-CPANEL-SETUP.md` (Part B NGINX, Part F Apache). Apache without mod_xsendfile cannot serve the media securely |
| FFmpeg / ffprobe | 5.0+ with libx264 + aac | Runs only in the background worker |
| Shell access | WP-CLI + cron or systemd | For the video worker |
| HTTPS | Yes | Secure cookies, PayPal |
| SMTP | Yes | Reliable invoice/expiry emails |

## Install
1. Upload `esp-course-platform.zip` in **Plugins → Add New → Upload** and activate it. Activation creates the tables, roles, private storage directory, the five pages (`/video-packages`, `/checkout`, `/payment`, `/my-courses`, `/watch`) and the scheduled tasks.
2. Add the `wp-config.php` constants from `deploy/wp-config.example.php`. At minimum set `ESPCP_PRIVATE_DIR` to a directory **outside the web root** that both PHP-FPM and the worker user can write.
3. Configure NGINX with `deploy/nginx.conf.example` and reload it. Then set **Streaming & Security → Media base URL**, for example `https://example.com/cp-media`.
4. Start the worker with `deploy/esp-cp-worker.service` (systemd) or the cron line in `deploy/crontab.example`.
5. Fill in **Invoice Settings**, **Tax Settings** (add the rules your accountant confirms) and **PayPal Settings** (sandbox). See `PAYPAL_SETUP.md`.
6. Open **Course Platform → System Status** and fix every item marked “Blocks production”. Then run the checks in `SECURITY_TESTS.md`.

## Theme integration
The plugin does not change the theme. Its templates use the theme’s `--esp-*` CSS variables with fallbacks, and all plugin CSS/JS lives in `assets/`. To override a template, copy it from `templates/` to `<theme>/course-platform/<file>.php`.

Shortcodes: `[cp_packages]`, `[cp_package id=""]`, `[cp_account]`, `[cp_checkout]`, `[cp_checkout_result]`, `[cp_dashboard]`, `[cp_player]`.

## Local development (WordPress Studio)
- Studio’s PHP server runs with `open_basedir` limited to the site folder and the system temp dir, and it has no NGINX.
- Private storage: set **General Settings → Private storage directory** to a folder under `$TMPDIR` (macOS may clear it after a reboot).
- Media delivery: Studio serves the site at its own HTTPS domain (e.g. `https://esp.wp.local`) and has no NGINX. Turn on development PHP delivery and leave **Media base URL** empty, so media is served from the same domain and receives the access cookie:
  ```bash
  studio wp course-platform dev-media on --user=1
  ```
  It applies the same token and path checks as `gateway/auth.php`, but PHP streams the files. System Status shows it as **blocks production**. Turn it off with `dev-media off`.
- Alternative (plain `http://localhost` only): `gateway/dev-gateway.js` (Node) on port 8882, with Media base URL `http://localhost:8882/cp-media`. It does not work behind a custom domain, because the cookie host differs.
- Worker: `studio wp course-platform worker --once --user=1`
- Tests: `studio wp eval-file wp-content/plugins/esp-course-platform/tests/run.php --user=1`

## WP-CLI
| Command | Purpose |
|---|---|
| `wp course-platform worker [--once] [--max-runtime=3300]` | Transcode videos and run queued jobs |
| `wp course-platform run-jobs` | Run due PDF/email jobs now |
| `wp course-platform reconcile` | Re-check unfinished PayPal orders |
| `wp course-platform reminders` | Send expiry reminders now |
| `wp course-platform status` | Readiness checks (exit 1 on a blocker) |
| `wp course-platform seed [--customers] [--skip-media] [--skip-transcode]` | Demo content (dev/staging only, see below) |
| `wp course-platform seed --reset --yes` | Remove all seeded content |

## Demo content (seeder)
`wp course-platform seed --customers` creates demo content. It is safe to re-run, because existing seeded items are updated, not duplicated. It creates:
- **6 video categories:** Fundamentals, Anatomy, Spine techniques, Peripheral joints, Ultrasound guidance, Clinical cases.
- **15 lessons:** short clips (20–30 s) generated with FFmpeg, showing the lesson title, a running clock and a tone, at 480p, 720p or 1080p. They go through the real pipeline (private storage → transcode → encrypted HLS → thumbnails).
- **7 packages:** Fundamentals €149/6 mo, Spine €249/1 yr, Peripheral Joints €199/6 mo, Ultrasound €299 (sale €249)/1 yr, Complete course €549/1 yr (all 15 videos), Clinical Cases €29/1 mo, and Workshop Attendee Access €39/3 mo (hidden, direct link only). Many videos are shared between packages.
- **3 demo customers** (`demo-student-1..3`, emails `@example.invalid`, random passwords) with complimentary access. Only created with `--customers`.

Every seeded item is marked with `_cp_seed`, so `--reset` removes exactly those items, along with their media files, thumbnails and complimentary access. Do not run the seeder on a live site.

## Upgrade, rollback, backup
- **Upgrade:** replace the plugin folder. Schema migrations run automatically (`espcp_db_version`) and are additive only.
- **Rollback:** restore the previous plugin folder. Because migrations are additive, older code ignores new columns. Take a database backup before any upgrade that bumps `Schema::VERSION`.
- **Back up together:** the database (all `wp_cp_*` tables plus `espcp_*` options) **and** the private directory. `secret/media.key` and `keys/` are needed to play existing videos, and `invoices/` holds the issued PDFs.
- **Restore:** restore both to the same point in time. If `secret/media.key` is lost, only active playback tokens are affected; restart playback. If `keys/` is lost, the affected videos must be re-uploaded.
- **Uninstall:** deleting the plugin keeps all data unless **General Settings → Delete all data on uninstall** is ticked. Private files are never deleted automatically.
