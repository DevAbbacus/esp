=== ESP Course Platform ===
Requires at least: 6.4
Requires PHP: 8.1
Stable tag: 1.3.1
License: GPLv2 or later

Video packages with PayPal checkout, time-limited access, tax-aware PDF invoices and protected HLS streaming.

See docs/SETUP.md before activating on a production server. Production requires NGINX (auth_request), FFmpeg and a CLI worker.

== Changelog ==

= 1.3.1 =
* Packages, videos, video categories and video tags are translated the Polylang way (+ icon). Translations only change the text; the video file, price, access period, video list, orders, access and watch progress stay on the English item and are shared by all languages.
* The "Translations" boxes from 1.3.0 are removed.
* Items without a language get the default language automatically (otherwise Polylang hides them).
* The language switcher keeps the video, package, order and list filters on plugin pages (e.g. /watch/?video=760 → /it/watch/?video=<Italian video>).

= 1.3.0 =
* Multilingual with Polylang / Polylang Pro: a Translations box on packages and videos (title, short description, description per language), per-language names on video categories and tags, and a Languages column.
* Plugin pages (packages, checkout, payment, my courses, watch) get a translated copy for every language, including languages added later; all plugin links follow the visitor's language.
* Front-end labels, emails and invoice PDF are translatable in Languages → Translations (group "ESP Course Platform"); emails and invoices use the customer's language.

= 1.2.1 =
* Private storage may live in wp-content/uploads on Apache/LiteSpeed: stronger deny-all .htaccess (Apache 2.2 and 2.4), and a System Status live check that the folder is refused to browsers (setup guide, Part H5).
* Changing the private storage directory creates the folder at once and warns if old files need moving.

= 1.2.0 =
* New Media delivery method "PHP (shared hosting, .htaccess only)": FFmpeg-converted, encrypted HLS on hosts where the server config cannot be changed. No extra .htaccess rules needed (setup guide, Part H).
* The video worker recreates missing private storage folders (keys, hls) instead of failing.

= 1.1.1 =
* Fix: account sign-up showed "Page not found" instead of the error message (e.g. email already registered). The name field is now "full_name".

= 1.1.0 =
* Basic hosting (no FFmpeg): uploads play as the original MP4/WebM, sent by PHP after the login, package and signed-cookie checks. Unused settings are hidden while it is on.
* `wp course-platform basic-hosting on|off` and `wp course-platform convert-originals` (convert to encrypted HLS later).
* Apache 2 delivery with mod_xsendfile (gateway/xsendfile.php, automatic .htaccess rule, System Status checks).
* .htaccess protection for internal plugin folders on Apache.
* Redesigned package listing (filters, pagination), checkout, watch page, login/register and customer dashboard; header account icon.
* Demo content seeder (`wp course-platform seed`).

= 1.0.0 =
* First release.
