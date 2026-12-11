# Test results — 2026-12-09 (local)

Environment: WordPress Studio, WP 7.1.5, PHP 8.3 (web) / 8.3 CLI, SQLite integration (not production-equivalent), FFmpeg 7.1.1, macOS.

## Automated: `tests/run.php` — **119 passed, 0 failed**
Groups: money parsing/rounding, calendar arithmetic, tax (exclusive/inclusive/multi-component/exemption), media tokens and path whitelist, CSV formula injection, package mapping and entitlements (stacking, expiry, revoke/restore, cross-user), locks and sequences, checkout, payment verification failures, webhooks, refunds and credit notes, invoice numbering, playback sessions (limits, TTL, ownership).

**Important:** PayPal is **mocked** in these tests (`pre_http_request`). They prove the plugin’s own logic: server-side amounts, verification, idempotency, entitlement grant/revoke, invoice/credit notes, webhook forgery and dedupe, and the reconciler. They do **not** prove the live sandbox integration. That needs sandbox credentials (`PAYPAL_SETUP.md`, step 6) and is still **not done**.

The first run found 4 real failures, now fixed and re-run:
- `Money::parse("12.345","EUR")` returned 1234500, because "." was taken as a thousands separator. Parsing is now strict.
- Two test expectations were corrected: CSV keeps genuine negative numbers numeric, and `generate_pdf` returns a relative path.

## Manual end-to-end (browser, local)
| Step | Result |
|---|---|
| Admin chunked upload of a 9.6 MB MP4 (3 chunks over HTTP) | Pass: draft video created, transcode queued |
| Worker `--once` | Pass: 2.4 s; 720p/480p/360p ladder; AES-128 key per asset; 5 thumbnails; featured image set |
| Segment encryption | Pass: `ffprobe` on a `.ts` fails without the key |
| Gateway bypass tests 1–9 (`SECURITY_TESTS.md`) | Pass: 401/403/404 as expected |
| Customer playback via cookie + dev gateway | Pass: 1280×720 playing, quality menu, moving watermark, access-until shown |
| All admin screens load with no PHP warnings | Pass, after two fixes (below) |

Bugs found and fixed during this pass:
1. Admins were denied the Video/Package screens, because WordPress treats a post type’s `edit_post` cap string as a meta cap. Meta caps now have their own names.
2. Studio’s `open_basedir` blocked private storage. The plugin now detects this, and the status page reports FFmpeg versions recorded by the worker instead of probing binaries from web PHP.

## Update 2026-12-10 — local playback on the Studio HTTPS domain
Studio moved the site to `https://esp.wp.local`, so the localhost:8882 Node gateway no longer received the media cookie. I added development-only PHP delivery (`wp course-platform dev-media on`), off by default and flagged by System Status. I verified it with curl, acting as `demo-student-1`:
- `POST /playback` returned 200, and the HttpOnly cookie was scoped to `esp.wp.local` and `/cp-media/<asset>/`.
- The master and variant playlists, the segment and the key all returned 200, and a Range request returned 206.
- The segment decrypted with the served key to 1080p H.264 + AAC.
- A request with no cookie returned 401, another video's path returned 401, traversal attempts returned 404 (not served), and a video outside the customer's package returned 403.

The in-app browser does not trust Studio's local certificate, so I could not watch the video visually on that domain.

## Not verified (blocks production)
- Real PayPal sandbox purchase, refund and webhooks (no credentials yet).
- NGINX `auth_request` config on the production host (only the Node dev gateway was tested locally).
- MySQL/InnoDB concurrency under load (SQLite locally).
- SMTP delivery.
- Safari native HLS playback, and mobile devices.
- Tax rules and invoice wording: need confirmation from the client’s accountant.
