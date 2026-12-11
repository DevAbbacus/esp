# ESP Course Platform: Settings and cPanel Server Setup

This guide covers:
- **Part A**: which cPanel hosting works, and why.
- **Part B**: step-by-step server setup on a cPanel/WHM server.
- **Part C**: every plugin setting, with recommended values.
- **Part D**: PayPal sandbox → live.
- **Part E**: go-live checklist, tests and backups.
- **Part F**: plain **Apache 2** servers (no NGINX) with mod_xsendfile.
- **Part G**: **Basic hosting (no FFmpeg)**, for servers that can't install FFmpeg, NGINX or mod_xsendfile.
- **Part H**: **FFmpeg with PHP delivery**, for shared hosting with FFmpeg where only `.htaccess` can be changed (no server config).

For day-to-day use (categories, videos, packages, customers), see **[README.md](README.md)**.

> Replace `USER` with the cPanel account username, `example.com` with the domain, and `public_html` with the WordPress folder if WordPress lives elsewhere.

---

## Part A: Hosting requirements

### What the plugin needs from the server

| Requirement | Why |
|---|---|
| **HTTPS** | Secure cookies, PayPal. |
| **PHP 8.1+** (8.3 recommended) with `sodium`, `openssl`, `mbstring`, `dom`/`xml`, `gd`, `curl`, `zip`, and **`proc_open` not disabled** for the command line | Encryption, invoices (PDF), video worker. |
| **MySQL 8 / MariaDB 10.6+** (InnoDB) | Orders, invoices and access use transactions. |
| **FFmpeg 5+ and ffprobe** with libx264 and AAC | Converts uploads to encrypted HLS. |
| **SSH + WP-CLI + cron** | The video worker runs from the command line, not in the browser. |
| **NGINX with `auth_request`**, or **Apache 2 with `mod_xsendfile`** | Sends the protected video files after the token check. PHP never streams video in production. NGINX: Part B. Apache 2: Part F. |
| A **private folder outside `public_html`** | Source videos, encryption keys, invoices. |
| **SMTP** | Reliable invoice and reminder emails. |
| Disk space | About 1.5–2× the size of your source videos (source + HLS qualities). |

### Which cPanel hosting works

| Hosting type | Works? | Notes |
|---|---|---|
| **cPanel VPS or dedicated server with WHM root access** | ✅ **Yes, recommended** | You can install FFmpeg, enable cPanel's NGINX (ea-nginx) and add the media rule. Follow Part B. |
| **Shared cPanel hosting** (no root) | ❌ **Not for production** | Usually no FFmpeg, no custom NGINX rules, and CPU limits that stop video conversion. The plugin installs, but videos cannot be processed or delivered securely. System Status will show blockers. |
| **Plain Apache 2 VPS** (Ubuntu/Debian, root access, no cPanel) | ✅ Yes | Install `mod_xsendfile` and follow **Part F**. |
| Managed WordPress hosting with NGINX (non-cPanel) | ⚠️ Possibly | Only if the host adds the NGINX rule from `deploy/nginx.conf.example` and allows FFmpeg and a cron worker. Ask them first. |

> **Why the web server matters:** each video file request must be checked against a short-lived signed cookie before the file is sent. Two production methods are supported:
> - **NGINX `auth_request`** (Part B): NGINX asks a tiny PHP check (`gateway/auth.php`), then serves the file itself.
> - **Apache 2 + `mod_xsendfile`** (Part F): a tiny PHP check (`gateway/xsendfile.php`, without loading WordPress) answers with an `X-Sendfile` header, and Apache sends the file.
>
> Apache **without** mod_xsendfile cannot deliver the videos securely. The **"Development: serve media through PHP"** option exists only for local testing, and System Status marks it as blocking production.

**Recommended VPS size:** 4 vCPU, 8 GB RAM and an SSD sized for your library. Video conversion is CPU-heavy, and more cores mean faster processing.

---

## Part B: cPanel / WHM server setup

### B1. Operating system and PHP (WHM)

1. **OS:** AlmaLinux / Rocky Linux 8 or 9 with a current cPanel & WHM.
2. **WHM → Software → EasyApache 4 → Customize**:
   - PHP versions: install **ea-php83** (or 8.2/8.1).
   - PHP extensions for ea-php83: `php83-php-fpm`, `php83-php-sodium`, `php83-php-mbstring`, `php83-php-xml`, `php83-php-gd`, `php83-php-curl` (may be built in), `php83-php-zip`, `php83-php-mysqlnd`, `php83-php-opcache`, `php83-php-intl` (recommended).
   - **Review → Provision.**
3. **WHM → Software → MultiPHP Manager**: set the domain to **PHP 8.3** and turn **PHP-FPM ON** for it.
4. **WHM → Software → MultiPHP INI Editor** (Editor Mode, ea-php83):
   ```ini
   memory_limit = 256M
   max_execution_time = 120
   post_max_size = 16M          ; uploads are sent in 4 MB chunks, so this is enough
   upload_max_filesize = 16M
   max_input_vars = 3000
   ```
   Check that `disable_functions` does **not** contain `proc_open`. The worker (CLI) needs it to run FFmpeg.
5. **Database:** MariaDB 10.6+ or MySQL 8 (**WHM → SQL Services → MySQL/MariaDB Upgrade**). Create the database in cPanel → **MySQL Databases**.
6. **SSL:** **WHM → SSL/TLS → Manage AutoSSL** → enable it for the account. Confirm `https://example.com` loads with a valid certificate.

### B2. Install cPanel's NGINX (ea-nginx)

1. **WHM → Software → NGINX Manager → Install** (the reverse-proxy mode, in front of Apache).
   Command-line alternative:
   ```bash
   dnf install ea-nginx
   ```
2. Check:
   ```bash
   nginx -v
   nginx -V 2>&1 | grep -o with-http_auth_request_module
   ```
   The second command must print `with-http_auth_request_module`.
3. Find the user NGINX runs as (needed for file permissions):
   ```bash
   ps -o user= -C nginx | sort -u
   ```
   On cPanel this is usually **`nobody`**. The steps below use `nobody`; replace it if yours differs.

### B3. Install FFmpeg

AlmaLinux/Rocky 9:
```bash
dnf install -y epel-release
dnf config-manager --set-enabled crb
dnf install -y https://mirrors.rpmfusion.org/free/el/rpmfusion-free-release-9.noarch.rpm
dnf install -y ffmpeg
```
AlmaLinux/Rocky 8: the same, but `--set-enabled powertools` and `rpmfusion-free-release-8.noarch.rpm`.

Check:
```bash
which ffmpeg ffprobe
ffmpeg -hide_banner -encoders | grep -E "libx264|aac"
```
Both encoders must be listed. Note the paths (usually `/usr/bin/ffmpeg` and `/usr/bin/ffprobe`).

> **CloudLinux servers:** LVE limits can kill FFmpeg. Give the account enough CPU and memory (**WHM → CloudLinux → LVE Manager**), or run the worker under a less limited user.

### B4. Install WP-CLI

```bash
curl -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
chmod +x /usr/local/bin/wp
sudo -u USER -i -- wp --info --path=/home/USER/public_html
```
Enable **SSH Access** for the cPanel account (**WHM → Account Functions → Manage Shell Access → Normal Shell**), or run commands as root with `sudo -u USER`.

### B5. Install WordPress and the plugin

1. Install WordPress in `public_html` (cPanel → WordPress Toolkit / Softaculous, or manually).
2. **Plugins → Add New → Upload Plugin** → `esp-course-platform.zip`. **Do steps B6 and B7 before you click Activate**, so the private folders are created in the right place.
3. Activate the ESP theme if it isn't already.

### B6. Private storage folder (outside the web root)

```bash
# As root
mkdir -p /home/USER/esp-cp-private
chown USER:USER /home/USER/esp-cp-private
chmod 750 /home/USER/esp-cp-private
```
This is outside `public_html`, so it can never be opened in a browser. PHP-FPM runs as `USER`, so it can write here, and so does the worker (cron runs as `USER`).

### B7. wp-config.php

Edit `/home/USER/public_html/wp-config.php` and add this **above** `/* That's all, stop editing! */`:

```php
/* ESP Course Platform */
define( 'ESPCP_PRIVATE_DIR', '/home/USER/esp-cp-private' );     // private storage (B6)
define( 'ESPCP_WEBSERVER_READS_MEDIA', true );                   // cPanel: NGINX (nobody) must read keys/ and hls/
define( 'ESPCP_STREAM_MEDIA_BASE_URL', 'https://example.com/cp-media' );

// PayPal: keep secrets out of the database. Use sandbox values first (Part D).
define( 'ESPCP_PAYPAL_ENVIRONMENT', 'sandbox' );
define( 'ESPCP_PAYPAL_CLIENT_ID', 'paste-client-id' );
define( 'ESPCP_PAYPAL_CLIENT_SECRET', 'paste-client-secret' );
define( 'ESPCP_PAYPAL_WEBHOOK_ID', 'paste-webhook-id' );

// Use the real cron jobs from B10 instead of visitor-triggered WP-Cron.
define( 'DISABLE_WP_CRON', true );
```

A constant always wins over the same setting in the admin, and the admin field is shown as locked. Any setting can be fixed this way: `ESPCP_` + the setting key in capitals with dots replaced by underscores. For example `stream.max_sessions` becomes `ESPCP_STREAM_MAX_SESSIONS`.

Now **activate the plugin**. If it was already active, deactivate and reactivate it (no data is lost). Activation creates `hls/`, `keys/`, `secret/`, `uploads/`, `invoices/` and `tmp/` inside the private folder. Check with `ls /home/USER/esp-cp-private`.

### B8. Let NGINX read the video files (ACL)

PHP runs as `USER`, but NGINX runs as `nobody`. Give `nobody` read-only access to `hls/` and `keys/` only. Never give it access to `secret/`, `uploads/` or `invoices/`.

```bash
# As root
P=/home/USER/esp-cp-private
dnf install -y acl                         # usually already installed
setfacl -m u:nobody:x /home/USER           # traverse the home dir (cPanel homes are usually 711 already)
setfacl -m u:nobody:x $P                   # traverse the private dir, no listing
setfacl -R -m u:nobody:rX $P/hls $P/keys   # read existing files
setfacl -R -d -m u:nobody:rX $P/hls $P/keys  # and every file created later
getfacl $P/keys | grep nobody              # should show user:nobody:r-x
```
`ESPCP_WEBSERVER_READS_MEDIA` (B7) makes the plugin create key files as `0640` and `keys/` as `0750`, so the ACL entry is not masked out.

Quick test, after the first video is processed:
```bash
sudo -u nobody test -r "$(ls -d $P/keys/*.key | head -1)" && echo "nginx can read keys"
sudo -u nobody ls $P/secret 2>/dev/null || echo "secret is private (good)"
```

### B9. NGINX media rule

ea-nginx includes custom files from `/etc/nginx/conf.d/users/USER/example.com/*.conf` inside the site's `server {}` block, and keeps them when it regenerates its configuration.

**1. Find the PHP-FPM socket for the domain:**
```bash
ls /opt/cpanel/ea-php83/root/usr/var/run/php-fpm/
grep -rh "fastcgi_pass\|php-fpm" /etc/nginx/conf.d/users/USER* 2>/dev/null | head
grep -l "example.com" /opt/cpanel/ea-php83/root/etc/php-fpm.d/*.conf
grep -E "^listen" /opt/cpanel/ea-php83/root/etc/php-fpm.d/example.com.conf
```
Use the `listen =` socket path. cPanel sets `listen.group = nobody`, so NGINX can connect to it.

**2. Log format (http level):** create `/etc/nginx/conf.d/esp-cp-logformat.conf`:
```nginx
# Media requests are logged without query strings or cookies.
log_format cp_media '$remote_addr - [$time_local] "$request_method $uri" $status $body_bytes_sent';
```

**3. Site rule:** create `/etc/nginx/conf.d/users/USER/example.com/esp-cp-media.conf`. Replace `USER`, the socket path and the WordPress path:
```nginx
# ESP Course Platform: protected HLS. PHP only says yes/no (204/401/403); NGINX serves the bytes.

# Never expose plugin internals directly.
location ~ ^/wp-content/plugins/esp-course-platform/(gateway|src|vendor|templates|tests|deploy|docs)/ { deny all; }

location ^~ /cp-media/ {
    access_log /var/log/nginx/cp-media.log cp_media;
    add_header Cache-Control "no-store" always;
    add_header X-Content-Type-Options "nosniff" always;
    error_page 401 = @cp_401;
    error_page 403 = @cp_403;

    # Encryption key → keys/<uuid>.key
    location ~ ^/cp-media/(?<cp_asset>[a-f0-9]{32})/enc\.key$ {
        auth_request /_cp_auth;
        default_type application/octet-stream;
        alias /home/USER/esp-cp-private/keys/$cp_asset.key;
    }
    # Playlists, segments, captions → hls/<uuid>/...
    location ~ ^/cp-media/(?<cp_asset>[a-f0-9]{32})/(?<cp_file>master\.m3u8|[a-z0-9]{2,12}/index\.m3u8|[a-z0-9]{2,12}/seg_[0-9]{5}\.ts|captions/[a-z]{2,3}(-[a-z0-9]{2,8})?\.vtt)$ {
        auth_request /_cp_auth;
        types { application/vnd.apple.mpegurl m3u8; video/mp2t ts; text/vtt vtt; }
        alias /home/USER/esp-cp-private/hls/$cp_asset/$cp_file;
    }
    return 403;
}

location = /_cp_auth {
    internal;
    fastcgi_pass unix:/opt/cpanel/ea-php83/root/usr/var/run/php-fpm/REPLACE-WITH-SOCKET.sock;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME /home/USER/public_html/wp-content/plugins/esp-course-platform/gateway/auth.php;
    fastcgi_param CP_SECRET_FILE  /home/USER/esp-cp-private/secret/media.key;
    fastcgi_param CP_MEDIA_PREFIX /cp-media;
    fastcgi_param HTTP_X_ORIGINAL_URI $request_uri;
    fastcgi_pass_request_body off;
    fastcgi_param CONTENT_LENGTH "";
}

location @cp_401 { add_header Cache-Control "no-store" always; return 401; }
location @cp_403 { add_header Cache-Control "no-store" always; return 403; }
```
`gateway/auth.php` runs as `USER` through PHP-FPM, so it can read `secret/media.key`, and NGINX never needs access to `secret/`.

**4. Test and reload:**
```bash
nginx -t && /usr/local/cpanel/scripts/restartsrv_nginx
```

**5. Turn off NGINX caching for the account** if you enabled it in NGINX Manager. The site rule already sends `no-store`, but logged-in pages must never be cached either.

**6. Quick checks** (expected results before anyone is logged in):
```bash
curl -s -o /dev/null -w "%{http_code}\n" https://example.com/cp-media/00000000000000000000000000000000/master.m3u8   # 401
curl -s -o /dev/null -w "%{http_code}\n" https://example.com/wp-content/plugins/esp-course-platform/gateway/auth.php # 403
```

### B10. Cron jobs (cPanel → Cron Jobs)

Add these two jobs in **cPanel → Advanced → Cron Jobs**. Find the PHP CLI path with `ls /opt/cpanel/ea-php83/root/usr/bin/php`.

**Every minute: video worker**, which processes uploads and sends queued emails and PDFs:
```bash
cd /home/USER/public_html && /usr/bin/flock -n /home/USER/.esp-cp-worker.lock /opt/cpanel/ea-php83/root/usr/bin/php /usr/local/bin/wp course-platform worker --once --quiet >/dev/null 2>&1
```

**Every 5 minutes: WordPress scheduled tasks**, which run PayPal reconciliation, expiry handling and reminders:
```bash
cd /home/USER/public_html && /opt/cpanel/ea-php83/root/usr/bin/php /usr/local/bin/wp cron event run --due-now --quiet >/dev/null 2>&1
```

`flock` stops a second worker from starting while a long video is still being converted. If you have root and prefer a permanent service, use `deploy/esp-cp-worker.service` (set `User=USER` and `WorkingDirectory=/home/USER/public_html`) instead of the first cron line.

### B11. Email (SMTP)

Install an SMTP plugin (for example *WP Mail SMTP*). Use a mailbox on the domain or a transactional provider, and set SPF, DKIM and DMARC in cPanel → **Email Deliverability**. Then go to **Course Platform → Email Settings → Send test email to me**.

### B12. Final check

```bash
sudo -u USER -i -- wp course-platform status --path=/home/USER/public_html
```
Or open **Course Platform → System Status**. Everything must be green except optional warnings. Then upload a short test video and confirm it reaches **Ready** within a few minutes.

---

## Part C: Plugin settings reference

All settings are under **Course Platform** in the admin menu. Secrets are stored encrypted and are never shown again after saving.

### C1. General Settings

| Setting | Default | Recommended / notes |
|---|---|---|
| Default currency | EUR | The currency for new packages (must be supported by PayPal). |
| Allow customer registration | On | Off = only admins create customer accounts. |
| Package content policy | Buyers see the current video list | Changes to a package apply to existing buyers. |
| Private storage directory | (empty) | Leave empty when `ESPCP_PRIVATE_DIR` is set in wp-config.php (recommended). Best outside `public_html`. Inside `wp-content/uploads` is allowed on Apache/LiteSpeed when System Status confirms browsers get 403 (Part H5). |
| Delete all data on uninstall | Off | **Keep off.** When on, deleting the plugin erases orders, invoices and access records. |

### C2. Streaming & Security

| Setting | Default | Recommended / notes |
|---|---|---|
| Media base URL | (empty) | `https://example.com/cp-media`. Must be on the **same domain** as the site, so the access cookie is sent. |
| Token lifetime (seconds) | 300 | 300. The player renews it automatically while watching. Allowed range 60–3600. |
| Heartbeat (seconds) | 45 | 45. Range 30–60. |
| Concurrent streams per account | 2 | 1–2 for individual licences. |
| When the limit is reached | Stop the oldest stream | Or "Refuse the new stream". |
| Session is stale after (seconds) | 120 | A stream with no heartbeat for this long stops counting. |
| Playback starts per minute | 20 | Rate limit against scraping. |
| Basic hosting (no FFmpeg) | Off | Tick only on a server without FFmpeg and without NGINX / mod_xsendfile (Part G). Uploads play as the original file, sent by PHP. Overrides the delivery method below. |
| Media delivery method | NGINX auth_request | **NGINX** (Part B), **Apache 2 with mod_xsendfile** (Part F) or **PHP (shared hosting, .htaccess only)** (Part H). Saving with Apache writes the `/cp-media` rule at the top of `.htaccess`. Switching back removes it. |
| Development: serve media through PHP | Off | **Must be off in production.** Only for local sites without NGINX. |
| Moving customer watermark | On | Shows the customer's ID and masked email over the video. |
| FFmpeg path / ffprobe path | (auto) | Leave empty if `ffmpeg` is on PATH, otherwise `/usr/bin/ffmpeg` and `/usr/bin/ffprobe`. |
| FFmpeg threads | 2 | About half the server's CPU cores, so the site stays responsive. |
| Processing timeout (seconds) | 7200 | Increase for very long lectures on small servers. |
| HLS segment length (seconds) | 6 | 6 is standard. |
| Thumbnail choices | 5 | Frames offered in the video's Thumbnail box. |
| Maximum upload (MB) | 4096 | Per file. Disk space matters more than PHP limits (chunked upload). |
| Allowed video types | mp4,mov,m4v,webm,mkv | Comma separated. |

### C3. PayPal Settings

| Setting | Notes |
|---|---|
| Environment | **Sandbox** while testing. Live needs the next setting. |
| Live payments approved | Tick only when the business has approved go-live. Otherwise the plugin stays in sandbox even if Live is selected. |
| Client ID / Client secret | From the PayPal app (Part D). Paste **only the value**, with no labels or spaces. Prefer the wp-config constants. |
| Webhook ID | From the PayPal webhook you create (Part D). Required, so webhooks can be verified. |
| Merchant (payer) ID | Your PayPal account's merchant ID (**PayPal → Account settings → Business information**). Used to check that payments went to your account. |
| Brand name on PayPal | Shown on PayPal's payment page, for example "European School of Prolotherapy". |
| Partial refunds | **Keep access** (default) or **Revoke access**. A full refund always revokes access. |
| When a dispute opens | **Flag the order only** (default) or **Suspend access** until resolved. |

The page shows the exact **Webhook URL** to copy into PayPal, and has a **Test connection** button.

### C4. Tax Settings

| Setting | Default | Notes |
|---|---|---|
| Calculate tax | On | Off = no tax lines at all. |
| Package prices include tax | Off | On = the price shown already includes tax (EU style). |
| Seller country (ISO-2) | (empty) | For example `IT`. **Required** for go-live. |
| Tax registration / scheme | (empty) | Printed on invoices, for example "VAT registered" or "OSS". |
| Rounding | Half up per tax component | Leave as is unless your accountant says otherwise. |
| Require full billing address | On | Keep on for invoices. |
| Tax classes | standard, reduced, zero | One per line. Packages pick one. |

**Tax rules** (table below the settings). Add one rule per rate your accountant confirms:

| Field | Example |
|---|---|
| Label | `VAT` |
| Tax class | `standard` |
| Country | `IT` (or `*` for any country) |
| Region | empty = whole country |
| Rate % | `22` |
| Priority | `1` (rules with different priorities add separate tax lines) |
| Effective from / to | Optional dates for rate changes |
| Exempt when the buyer gives a tax ID | For B2B reverse charge. The ID is **not** checked online, so review those orders. |
| Exemption note on invoice | For example "Reverse charge – Art. 196 Directive 2006/112/EC" |

With no tax rules, orders have zero tax. System Status warns about this. Tax rates are a business and legal decision, so confirm them with an accountant.

### C5. Invoice Settings

| Setting | Notes |
|---|---|
| Legal name, Trading name, Address, Contact email, Phone | Printed on every invoice. Legal name and address are **required**. |
| Tax / VAT ID, Company registration number | Printed when filled in. |
| Logo | Media Library ID of a PNG/JPG (Media → open image → ID in the address bar). |
| Invoice number prefix | Default `INV-{Y}-` (`{Y}` = year). Numbers are sequential and never reused. |
| Number padding | Default 5, so `INV-2026-00001`. |
| Credit note prefix | Default `CN-{Y}-`. |
| Date format | PHP format, default `d/m/Y`. |
| Terms / notes, Footer | Free text on the PDF. |
| Attach PDF to invoice email | On. |

> Set the prefix and padding **before the first real sale**. Changing them later doesn't renumber issued invoices.

### C6. Email Settings

| Setting | Default | Notes |
|---|---|---|
| From name / From address | (site name / WordPress default) | Use an address on your domain that SMTP is allowed to send from. |
| Purchase confirmation | On | Includes the invoice PDF when enabled above. |
| Expiry reminders and notices | On | |
| Remind this many days before expiry | `7,1` | Comma separated. |
| Refund notification | On | |

The **Send test email to me** button checks delivery.

---

## Part D: PayPal sandbox → live

1. Go to **developer.paypal.com → Apps & Credentials → Sandbox → Create App** (type *Merchant*). Copy the **Client ID** and **Secret** into wp-config constants (B7) or **PayPal Settings**.
2. In the same app, go to **Webhooks → Add Webhook**:
   - URL: `https://example.com/wp-json/course-platform/v1/paypal/webhook`
   - Events: `CHECKOUT.ORDER.APPROVED`, `PAYMENT.CAPTURE.COMPLETED`, `PAYMENT.CAPTURE.PENDING`, `PAYMENT.CAPTURE.DECLINED`, `PAYMENT.CAPTURE.DENIED`, `PAYMENT.CAPTURE.REFUNDED`, `PAYMENT.CAPTURE.REVERSED`, `CUSTOMER.DISPUTE.CREATED`, `CUSTOMER.DISPUTE.RESOLVED`
   - Copy the **Webhook ID** into settings.
3. Test with a **sandbox buyer account** (**Testing Tools → Sandbox Accounts**): buy a package, check the order, invoice, access and email, then refund it from **Orders**.
4. **Going live** (only with business approval):
   - Switch the developer dashboard to **Live**, create a live app and a live webhook with the same URL and events.
   - Put the live Client ID, Secret and Webhook ID in place, and set `ESPCP_PAYPAL_ENVIRONMENT` to `live` (or Environment = Live).
   - Tick **Live payments approved**. Set **Merchant (payer) ID**.
   - Make one small real purchase and refund it.

More detail: `docs/PAYPAL_SETUP.md`.

---

## Part E: Go-live checklist, tests and backups

### Checklist
- [ ] HTTPS valid, and the site URL in **Settings → General** starts with `https://`.
- [ ] MySQL/MariaDB (not SQLite).
- [ ] FFmpeg found, worker heartbeat recent (**System Status**).
- [ ] Private storage outside `public_html`, `ESPCP_WEBSERVER_READS_MEDIA` + ACL done (B8).
- [ ] NGINX rule (B9) or Apache X-Sendfile (Part F) live: the curl checks return 401/403, and System Status shows the delivery check green. A test video plays for a customer with access and is refused for one without access.
- [ ] **Development: serve media through PHP** is **off**.
- [ ] Media base URL = `https://example.com/cp-media`.
- [ ] Invoice seller details, seller country and tax rules filled in.
- [ ] PayPal credentials, Webhook ID and Merchant ID. Sandbox purchase and refund tested.
- [ ] SMTP working (test email received).
- [ ] Cron jobs running (B10). `DISABLE_WP_CRON` set.
- [ ] Demo content removed: `wp course-platform seed --reset --yes`. Delete test packages and videos.
- [ ] Backups scheduled (below).
- [ ] **System Status** shows no "Blocks production" items.

The full security test list (token expiry, forged tokens, path traversal, other customers' videos, refund/revoke) is in `docs/SECURITY_TESTS.md`.

### Backups
Back up these **together**, from the same point in time:
1. **The database**: all `wp_cp_*` tables and `espcp_*` options (cPanel → Backup, or JetBackup).
2. **The private folder** `/home/USER/esp-cp-private`:
   - `keys/`: without these, existing videos cannot play and must be re-uploaded.
   - `invoices/`: issued PDF invoices (legal records).
   - `hls/` and `uploads/`: converted videos and sources (large; can be re-created from sources).
   - `secret/media.key`: if it is lost, only active playback sessions are affected.

cPanel's account backup includes `/home/USER`, so it covers the private folder too. Check this in **WHM → Backup Configuration**.

### Updating the plugin
Upload the new ZIP (**Plugins → Add New → Upload → Replace current**). Database changes run automatically and only ever add columns or tables. Back up first.

---

## Part F: Apache 2 servers (mod_xsendfile)

Use this when the site runs on **Apache 2 without NGINX**, for example an Ubuntu/Debian VPS. Everything in Parts B3–B7, B10–B12, C, D and E still applies (FFmpeg, WP-CLI, private folder, wp-config, cron, SMTP, settings, PayPal). Only the media delivery differs: skip B2, B8 and B9 and do the steps below.

### How it works
```
Browser ──GET /cp-media/<video>/1080p/seg_00001.ts──> Apache
   .htaccess rewrite ──> gateway/xsendfile.php   (checks the signed cookie; no WordPress loaded)
        ├─ not allowed ─> 401 / 403
        └─ allowed ────> "X-Sendfile: /srv/esp-cp-private/hls/<video>/1080p/seg_00001.ts"
Apache (mod_xsendfile) streams that file itself, with Range support
```
PHP only checks the cookie and sends a header, so long videos never hold PHP processes open.

### F1. Install and enable the modules
Ubuntu / Debian:
```bash
sudo apt install libapache2-mod-xsendfile
sudo a2enmod xsendfile rewrite
```
RHEL / AlmaLinux / Rocky: `mod_xsendfile` is in EPEL (`dnf install epel-release && dnf install mod_xsendfile`), or build it from source.

Check:
```bash
apachectl -M | grep -E "xsendfile|rewrite"
```
Both `xsendfile_module` and `rewrite_module` must be listed.

> **cPanel / EasyApache 4:** mod_xsendfile is not part of the standard EasyApache module list on every version. If WHM → EasyApache 4 doesn't offer it, use **ea-nginx and Part B** instead.

### F2. Private folder and wp-config.php
Same as B6–B7. On a typical Ubuntu server, Apache and PHP both run as `www-data`:
```bash
sudo mkdir -p /srv/esp-cp-private
sudo chown www-data:www-data /srv/esp-cp-private
sudo chmod 750 /srv/esp-cp-private
```
```php
define( 'ESPCP_PRIVATE_DIR', '/srv/esp-cp-private' );
define( 'ESPCP_STREAM_MEDIA_BASE_URL', 'https://example.com/cp-media' );
define( 'ESPCP_STREAM_DELIVERY', 'xsendfile' );   // optional: lock the delivery method to Apache
```
`ESPCP_WEBSERVER_READS_MEDIA` is only needed if Apache and PHP run as **different** users (for example PHP-FPM pools per site, or cPanel). Then also give the Apache user read access with the ACL commands from B8 (`setfacl … u:www-data:rX …` on `hls/` and `keys/`).

### F3. Virtual host
Add this inside the site's `<VirtualHost *:443>` (full example: `deploy/apache-xsendfile.conf.example`). Adjust the two paths:
```apache
<IfModule mod_xsendfile.c>
    <Directory /var/www/html/wp-content/plugins/esp-course-platform/gateway>
        XSendFile On
        XSendFilePath /srv/esp-cp-private
        SetEnv CP_XSENDFILE 1
    </Directory>
</IfModule>
<Directory /srv/esp-cp-private>
    Require all denied
</Directory>
```
- `XSendFilePath` limits X-Sendfile to the private folder.
- `SetEnv CP_XSENDFILE 1` tells the gateway that the module is really active. If the module were missing, Apache would send an empty page, so without this flag the gateway answers **500** instead.
- The site's `<Directory /var/www/html>` must allow `.htaccess` (`AllowOverride All`, or at least `FileInfo`), which WordPress permalinks already need.

```bash
sudo apachectl configtest && sudo systemctl reload apache2
```

### F4. Switch the plugin to Apache
**Course Platform → Streaming & Security → Media delivery method → "Apache 2 with mod_xsendfile" → Save.**

The plugin then:
- writes this block at the **top** of `/var/www/html/.htaccess`, before the WordPress rules, so WordPress doesn't catch `/cp-media/`:
  ```apache
  # BEGIN ESP Course Platform media
  <IfModule mod_rewrite.c>
  RewriteEngine On
  RewriteBase /
  RewriteRule ^cp\-media/ wp-content/plugins/esp-course-platform/gateway/xsendfile.php [L]
  </IfModule>
  # END ESP Course Platform media
  ```
- writes `wp-content/espcp-gateway.php`, which tells the gateway where the private folder is. It contains paths only, no secrets.

If `.htaccess` is not writable, the settings page shows the exact lines to paste yourself. Switching back to NGINX, or deactivating the plugin, removes the block and the file.

The plugin also ships its own `.htaccess` files, so on Apache only `assets/` (CSS, JS, player) and `gateway/xsendfile.php` can be opened in a browser. `src/`, `templates/`, `tests/`, `deploy/`, `docs/`, `vendor/`, `languages/`, the other gateway scripts, and the markdown and composer files all return **403**. On NGINX the same protection comes from the `deny` rule in B9.

### F5. Check
1. **Course Platform → System Status** should show:
   - **Apache: .htaccess media rule**: present
   - **Apache: mod_xsendfile loaded**: yes (shown only when PHP runs as an Apache module; with PHP-FPM, use the live check)
   - **Protected media delivery (live check)**: 401 without a cookie, as expected
2. From your computer:
   ```bash
   curl -s -o /dev/null -w "%{http_code}\n" https://example.com/cp-media/00000000000000000000000000000000/master.m3u8   # 401
   curl -s -o /dev/null -w "%{http_code}\n" https://example.com/cp-media/00000000000000000000000000000000/source.mp4   # 403
   curl -s -o /dev/null -w "%{http_code}\n" https://example.com/wp-content/plugins/esp-course-platform/gateway/auth.php # 403
   curl -s -o /dev/null -w "%{http_code}\n" https://example.com/wp-content/espcp-gateway.php                           # 200, empty body
   curl -s -o /dev/null -w "%{http_code}\n" https://example.com/wp-content/plugins/esp-course-platform/tests/run.php   # 403
   curl -s -o /dev/null -w "%{http_code}\n" https://example.com/wp-content/plugins/esp-course-platform/README.md       # 403
   ```
3. Log in as a customer with access and play a video. In the browser's developer tools (Network), the `.ts` segments must return **200** (or **206**) with a non-zero size. Log in as a customer **without** access: the watch page shows the lock screen, and copying a segment URL into a new private window returns **401**.

| Symptom | Cause |
|---|---|
| 404 from WordPress on `/cp-media/...` | The `.htaccess` block is missing or below the WordPress block, or `AllowOverride` is off. |
| 500 | `CP_XSENDFILE` not set (vhost not updated or module not loaded), or the private folder path is wrong. |
| 200 but empty `.ts` / player error | mod_xsendfile isn't processing the header. Check `XSendFile On` is in the gateway `<Directory>`, and `XSendFilePath` matches `ESPCP_PRIVATE_DIR`. |
| 403 for every file while playing | The cookie isn't reaching `/cp-media`: the Media base URL must be on the **same domain** as the site, over HTTPS. |

---

## Part G: Basic hosting (no FFmpeg)

For a server where FFmpeg, NGINX and mod_xsendfile **can't** be installed, but you still want the courses running. Tick **Course Platform → Streaming & Security → Basic hosting (no FFmpeg)** and save (or run `wp course-platform basic-hosting on`, or add `define( 'ESPCP_STREAM_BASIC_HOSTING', true );` to `wp-config.php`).

### What changes

| | Full setup | Basic hosting |
|---|---|---|
| After upload | FFmpeg converts to encrypted HLS (several qualities) | **Ready immediately**; the original file plays |
| File types | MP4, MOV, M4V, WEBM, MKV | **MP4 (H.264 + AAC), M4V, WEBM** only; MOV/MKV are refused with a message |
| Who sends the video | NGINX or Apache (mod_xsendfile) | **PHP**, with seeking (Range) support |
| Quality menu | Yes (1080p/720p/480p…) | No: one quality, the original |
| Encryption | AES-128 | None: a logged-in customer with access could save the file |
| Thumbnails | Frames picked automatically | None: set a **Featured Image** on each video |
| Duration | Read by ffprobe | Read by the browser at upload (or filled in on first playback) |
| Cron | Worker + jobs | Only `run-jobs` (emails, PDFs); the worker isn't needed |

**Still the same:** login, package access and expiry, session limits, the watermark, signed short-lived media cookies (a video URL without a valid cookie returns **401**, and a cookie for one video doesn't open another), checkout, PayPal, invoices, dashboard and progress.

**The settings page adapts.** While Basic hosting is ticked, the fields it doesn't use are hidden: Media delivery method, Media base URL, Development PHP delivery, and the FFmpeg/HLS fields (paths, threads, timeout, segment length, thumbnail choices). Their values are kept and come back when you untick. The upload page then only accepts MP4, M4V and WebM.

**What customers and the browser see.** The watch page's HTML contains no video address. When the customer presses play, the plugin checks login and package, then sends the player an address like `/cp-media/<random id>/original.mp4` and a signed cookie that only works for that video and lasts about 5 minutes (renewed automatically while watching). In the browser's Network tab there is **one MP4 request** (repeated with byte ranges while seeking) instead of the many small `.ts` chunks of the full setup. The address alone is useless: without the cookie, or after it expires, it returns **401**, so a shared link doesn't play for anyone else. The original file name never appears.

**Chunked upload keeps working.** Files go up in 4 MB pieces, so videos far larger than PHP's upload limit can be uploaded.

### Good to know
- Export videos as **MP4, H.264 video, AAC audio**, with "fast start" / "web optimised" on if your editor offers it, so playback starts before the whole file loads.
- PHP sends every video byte, so each viewer holds a PHP process while watching. Fine for a small number of viewers at once; for real traffic, move to the full setup.
- If the host has a PHP **max execution time** that kills long requests, playback may stop on long videos; the player then refreshes and continues from the same point once. Ask the host to allow long requests for `/cp-media/` if this happens often.
- System Status shows Basic hosting as a warning (`??`), not as a blocker.

### Moving to the full setup later
Nothing needs re-uploading:
1. Have FFmpeg installed, choose a Media delivery method (NGINX Part B, mod_xsendfile Part F, or PHP Part H), and add the worker cron (B10).
2. Untick **Basic hosting** and save (or `wp course-platform basic-hosting off`).
3. Run `wp course-platform convert-originals`. It queues every video that still plays its original file. Customers keep watching the original until each conversion is ready, then switch automatically to encrypted HLS.

---

## Part H: FFmpeg with PHP delivery (only .htaccess can be changed)

Use this when FFmpeg is installed but you **cannot** change the web-server config, so NGINX `auth_request` (Part B) and `XSendFilePath` (Part F) are not possible. Videos are converted to **encrypted HLS** as in the full setup. The only difference is that PHP, not the web server, sends the video segments after checking the access cookie.

| | Basic hosting (Part G) | **PHP delivery (this part)** | NGINX / mod_xsendfile |
|---|---|---|---|
| FFmpeg | not needed | **needed** | needed |
| Server config changes | none | **none** (.htaccess only) | yes |
| What the browser gets | the original MP4 | **AES-128 encrypted HLS segments** | encrypted HLS |
| Quality switching | no | **yes (720p / 480p …)** | yes |
| MOV / MKV uploads | refused | **accepted (converted)** | accepted |
| Server load per viewer | PHP streams one file | PHP sends one small segment every few seconds | web server only |
| Suitable for | demos | **small to medium audience** | any audience |

### H1. .htaccess rules

**Nothing to add by hand.** WordPress's standard block already sends `/cp-media/…` (a path with no real file) to `index.php`, where the plugin answers it before WordPress builds a page. Make sure the block is in the site's `.htaccess` (Settings → Permalinks → Save writes it):

```apache
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
```

The plugin's own `.htaccess` files already deny its internal folders, and the private storage folder gets a "deny all" `.htaccess` too. This works the same on Apache and LiteSpeed.

**Caching:** a page cache (LiteSpeed Cache, WP Rocket, the host's cache) must not cache `/cp-media/`. The plugin sends `Cache-Control: no-store` on every media response. If your cache plugin has an exclude list, also add `/cp-media/`.

### H2. Settings

1. **Course Platform → Streaming & Security**
   - Untick **Basic hosting (no FFmpeg)**.
   - **Media delivery method** → **PHP (shared hosting, .htaccess only)**.
   - **Media base URL** → leave empty (it's ignored in this mode).
   - **FFmpeg path** / **ffprobe path** → the full paths from `command -v ffmpeg` and `command -v ffprobe` (run as the cPanel user, e.g. `/usr/bin/ffmpeg`).
   - Leave **Development: serve media through PHP** unticked.
   - Save.
2. Add the two **cron jobs** from **B10**. The first one runs the video worker that converts uploads, so without it uploads stay "Queued". Use your real folder instead of `public_html` (for example `/home/USER/esp.mintbig.com`).
3. Run the worker once by hand over SSH to check FFmpeg works:
   ```bash
   cd /home/USER/public_html && wp course-platform worker --once
   ```
4. If videos were uploaded while Basic hosting was on, convert them: `wp course-platform convert-originals`, then let the cron worker run.

### H3. Checks

- **System Status**: FFmpeg / ffprobe ✓ (after the worker has run once), "Video worker heartbeat" ✓, "Protected media delivery (live check)" ✓ (401 without a cookie).
- Upload a short video: it goes Queued → Processing → Ready within a few minutes.
- Play it as a customer, then copy a video URL from the browser's Network tab and open it in a private window: it must return **401**.

```bash
curl -s -o /dev/null -w "%{http_code}\n" https://example.com/cp-media/00000000000000000000000000000000/master.m3u8   # 401
```

### H4. Limits

- Each segment request starts PHP (plugins load, no page is built). That's fine for tens of viewers at once. For hundreds, move to NGINX or mod_xsendfile, where nothing else changes: switch the Media delivery method and the same files and cookies are used.
- Long conversions run in the cron worker (PHP CLI), not in the website. If the host kills long CLI processes, lower **Threads** or ask the host to allow them.

### H5. Private storage inside wp-content/uploads

The safest place for private files is **outside** the website folder (the default: `esp-cp-private` next to the WordPress folder). If you want them in `wp-content/uploads/esp-cp-private` instead (for example so backup or migration plugins that copy `uploads` include the videos), the plugin allows it on **Apache and LiteSpeed**, where `.htaccess` files are obeyed.

**How it stays private**
- The plugin writes this `.htaccess` in the folder (and rewrites it if it's changed or missing):
  ```apache
  # ESP Course Platform: private files. Nothing here may be served to browsers.
  <IfModule mod_authz_core.c>
  	Require all denied
  </IfModule>
  <IfModule !mod_authz_core.c>
  	Order deny,allow
  	Deny from all
  </IfModule>
  ```
- Every file and sub-folder (`sources`, `hls`, `keys`, `invoices`, `secret`, …) then returns **403** to browsers. Customers still watch videos, because those go through `/cp-media/…` after the cookie check, never through this folder.
- Only you can reach the files: over SFTP, SSH or cPanel File Manager.

**Set it up**
1. Put this in `wp-config.php`, above `/* That's all, stop editing! */` (or enter the same path in **Settings → Private storage directory**):
   ```php
   define( 'ESPCP_PRIVATE_DIR', __DIR__ . '/wp-content/uploads/esp-cp-private' );
   ```
2. If files already exist in the old folder, move its **contents** (not the old `.htaccess`) into the new one over SSH:
   ```bash
   mkdir -p ~/esp.mintbig.com/wp-content/uploads/esp-cp-private
   rsync -a --exclude .htaccess ~/esp-cp-private/ ~/esp.mintbig.com/wp-content/uploads/esp-cp-private/
   ```
   Keep `secret/media.key`: without it, every open player has to reload once.
3. Open **System Status**. The row **"Private storage blocked from the web (live check)"** must show ✓. The plugin puts a random test file in the folder, asks the site for it, and expects it to be refused.
4. Check by hand in a private window. Both must show **403 Forbidden**:
   ```
   https://example.com/wp-content/uploads/esp-cp-private/.htaccess
   https://example.com/wp-content/uploads/esp-cp-private/secret/media.key
   ```

**When it is not safe**
- **NGINX-only servers** ignore `.htaccess`, so the files would be public. System Status then shows **EXPOSED** and blocks go-live. Use a folder outside the website instead.
- Plugins that **copy or sync `uploads` somewhere public** (CDN / S3 offload, image optimisers that rewrite files) must exclude `esp-cp-private`.
- Backups of `uploads` now contain the videos **and the encryption keys**. Keep backups private.

