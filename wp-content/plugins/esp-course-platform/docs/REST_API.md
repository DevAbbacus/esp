# REST API — namespace `course-platform/v1`

Auth: the WordPress login cookie plus an `X-WP-Nonce` header (`wp_rest`). Every response is `Cache-Control: no-store`. Errors use the WP_Error JSON format `{code, message, data:{status}}`.

## Customer
| Method | Route | Body / params | Returns |
|---|---|---|---|
| GET | `/packages` | – (public) | Listed, purchasable packages |
| GET | `/videos` | – | Videos the user can watch, with progress and expiry |
| GET | `/orders` | – | The user’s orders |
| GET | `/invoices` | – | Invoices and credit notes with download URLs |
| GET | `/invoices/{id}/download`, `/credit-notes/{id}/download` | `_wpnonce` | PDF (owner or finance staff only) |
| POST | `/playback` | `video_id` | `{session, manifest, expires_in, refresh_in, heartbeat, resume, duration, captions[], watermark, access_until}` and sets the HttpOnly media cookie |
| POST | `/playback/refresh` | `session` | `{expires_in, refresh_in}` (new cookie; access re-checked) |
| POST | `/playback/heartbeat` | `session, position, duration` | `{ok}` or 403/409 when access ended or the stream was replaced |
| POST | `/playback/end` | `session` | `{ok}` (also accepts `sendBeacon` with `_wpnonce`) |
| POST | `/progress` | `video_id, position, duration` | `{ok}` |
| POST | `/checkout/quote` | `package_id`, billing fields | Server-side tax quote |
| POST | `/checkout` | `package_id`, billing fields | `{order_id, number, paypal_order_id}` |
| POST | `/checkout/capture` | `order_id` | `{status, redirect}` |
| POST | `/checkout/cancel` | `order_id` | `{ok}` |

Playback error codes: `login_required` 401, `account_inactive` 403, `not_found` 404, `not_ready` 409, `purchase_required` 403, `not_available` 403, `too_many_sessions` 409, `session_replaced` 409, `session_ended` 409, `asset_replaced` 409, `rate_limited` 429.

## PayPal
| POST | `/paypal/webhook` | Raw PayPal event | 200 processed/duplicate, 400 malformed, 401 signature failed, 503 PayPal unreachable (PayPal retries), 500 processing error (PayPal retries) |

## Admin (`cp_manage_courses`)
| Method | Route | Purpose |
|---|---|---|
| POST | `/admin/uploads` | `{filename, size}` → `{id, chunk_size, received}` |
| GET | `/admin/uploads/{id}` | Resume: `{received, size}` |
| PUT | `/admin/uploads/{id}?offset=N` | Raw chunk (`application/octet-stream`) |
| POST | `/admin/uploads/{id}/complete` | `{video_id?, title?}` → creates/replaces the asset and queues transcoding |
| GET | `/admin/videos/search?q=` | Library search for package mapping |
| GET | `/admin/videos/{id}/status` | Processing status |
| POST | `/admin/videos/{id}/thumbnail` | `{index}` → featured image |
| GET | `/admin/videos/{id}/thumbs/{index}` | Private thumbnail candidate |
| POST | `/admin/videos/{id}/retry` | Retry failed processing |
| POST / DELETE | `/admin/videos/{id}/captions[/{lang}]` | Add (multipart `file, lang, label`) or remove WebVTT |

## Media (served by NGINX, not PHP)
`{media_base}/{asset}/master.m3u8`, `{rendition}/index.m3u8`, `{rendition}/seg_NNNNN.ts`, `enc.key`, `captions/{lang}.vtt`. Access is authorised by the `espcp_media` cookie (path-scoped to the asset, TTL ≤ 300 s, never past the customer’s access).
