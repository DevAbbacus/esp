<?php
// Add to wp-config.php (above "That's all, stop editing!"). No real secrets in this file.
define( 'ESPCP_PRIVATE_DIR', '/srv/esp-cp-private' );            // outside the web root, writable by PHP + worker
define( 'ESPCP_PAYPAL_ENVIRONMENT', 'sandbox' );                  // 'live' only after approval
define( 'ESPCP_PAYPAL_CLIENT_ID', 'replace-me' );
define( 'ESPCP_PAYPAL_CLIENT_SECRET', 'replace-me' );             // keep out of the database
define( 'ESPCP_PAYPAL_WEBHOOK_ID', 'replace-me' );
define( 'ESPCP_STREAM_MEDIA_BASE_URL', 'https://example.com/cp-media' );
define( 'DISABLE_WP_CRON', true );
// cPanel / any server where NGINX and PHP-FPM run as different users: let NGINX read keys/ and hls/ (with an ACL, see SETTINGS-AND-CPANEL-SETUP.md, step B8).
// define( 'ESPCP_WEBSERVER_READS_MEDIA', true );                               // when using the real cron above
