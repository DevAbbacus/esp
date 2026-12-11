# Admin guide

**Roles:**
- **Administrator** has everything.
- **Course Manager** has videos, packages and customers.
- **Finance Manager** has orders, payments, invoices, refunds, tax/invoice/PayPal settings and reports.

## Videos
1. Open **Upload Videos** and drop one or more files (mp4, mov, m4v, webm, mkv). Uploads go in 4 MB resumable chunks straight into private storage.
2. Each file becomes a draft video with the status *Queued*. The worker converts it to encrypted HLS (up to 1080p/720p/480p/360p, never above the source) and creates 5 thumbnail choices.
3. Open the video and:
   - edit the title, description and excerpt;
   - pick a thumbnail frame or set your own Featured Image;
   - add WebVTT captions;
   - set the instructor;
   - **Publish**.
4. **Replace video file** uploads a new version. Customers keep watching the old one until the new one is ready. The old files are deleted one day later.
5. Failed processing shows the FFmpeg error and a **Retry** button.

## Packages
- Set the price (with an optional sale price), currency, tax class, access period (e.g. 6 months or 1 year) and visibility (*Listed*, *Hidden – direct link*, *Not for sale*).
- Add videos with the search box and drag to reorder. One video can belong to many packages.
- Changing the video list affects existing buyers. If customers have active access you are asked to confirm, and the change is written to the audit log. Price changes apply only to new orders.

## Customers and access
- **Customers** lists buyers with links to their access, orders and sessions.
- **Customer Access** grants complimentary access (by email or user ID), or extends, revokes or restores access. Each action asks for a reason, which goes to the audit log. A revoked customer’s player stops within one heartbeat.
- **Playback Sessions** shows streams. Use *3+ networks in 24 hours* to spot shared accounts.

## Money
- **Orders → order** shows:
  - items, tax breakdown, billing, payments and webhook events;
  - **Refund** (full or partial; access follows the refund policy);
  - **Check payment with PayPal now** for stuck orders.
- **Invoices / Credit notes:** download, regenerate the PDF (same number, from the stored snapshot) or resend the email. Issued documents are never edited.
- **Reports** cover revenue, tax by jurisdiction, refunds, package sales, customers, viewing and suspicious sessions. Every report has a CSV export, made safe for spreadsheets.

## Settings and status
- **Tax Settings:** inclusive/exclusive prices, rounding, classes, and rules per country/region with priorities, exemption by tax ID and effective dates. No rate is preset.
- **Invoice Settings:** seller details, numbering (`INV-{Y}-00001`), terms and footer.
- **PayPal Settings:** see `PAYPAL_SETUP.md`. The secret is never shown again after saving.
- **Streaming & Security:** media URL, token TTL, heartbeat, concurrent streams and the policy when the limit is reached, watermark, FFmpeg paths, upload limits.
- **Email Settings:** sender details, reminder days (e.g. `7,1`), and a test email button.
- **System Status:** readiness gate, storage use and the job queue (with retry).
- **Audit Logs:** sensitive actions, with secrets and tokens redacted.
