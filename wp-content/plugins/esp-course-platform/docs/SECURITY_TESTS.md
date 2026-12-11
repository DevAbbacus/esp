# Media protection tests (run on every environment)

Replace `BASE` with your media base URL and `ASSET` with a ready asset UUID (Video → processing box, or the `uuid` column in `wp_cp_video_assets`).

| # | Request | Expected |
|---|---|---|
| 1 | `curl -I BASE/ASSET/master.m3u8` (no cookie) | 401 |
| 2 | `curl -I BASE/ASSET/enc.key` | 401 |
| 3 | `curl -I BASE/ASSET/720p/seg_00000.ts` | 401 |
| 4 | Forged cookie: `-H 'Cookie: espcp_media=v1.xxx.yyy'` | 401 |
| 5 | Valid cookie for another asset | 403 |
| 6 | Expired cookie (wait for the TTL) | 401 |
| 7 | `BASE/ASSET/source.mp4`, `BASE/ASSET/%2e%2e/secret/media.key` | 403 |
| 8 | Direct web path to the private dir (e.g. `/../esp-cp-private/`) | 403/404 |
| 9 | `ffprobe` on a downloaded `.ts` without the key | “Invalid data” (encrypted) |
| 10 | Logged-in user without access: `POST /wp-json/course-platform/v1/playback {"video_id":N}` | 403 `purchase_required` |
| 11 | Third concurrent stream on one account (limit 2) | oldest stopped at its next heartbeat, or new stream refused (per policy) |
| 12 | Revoke access in admin while watching | player stops within one heartbeat (≤ 60 s) |

Local results from 2026-12-09 (Node dev gateway, which uses the same rules as `gateway/auth.php`): tests 1–9 all returned the expected codes. Tests 10–11 are covered by `tests/run.php`. Test 12 is covered at the logic level by the heartbeat re-check (Playback::heartbeat → authorise).

Limits (be honest with the client): this is AES-128 HLS with short-lived signed cookies and a visible watermark. It is **not DRM**. A paying viewer can still record the screen, and a determined user with access can capture the key while their token is valid. Real DRM (Widevine/FairPlay) needs a paid provider (Phase 2 `PlaybackAuthorizer`).
