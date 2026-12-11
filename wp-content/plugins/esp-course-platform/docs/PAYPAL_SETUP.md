# PayPal setup (Orders v2, Checkout JS SDK)

Card payments go through PayPal Checkout (PayPal account or guest card, depending on PayPal’s eligibility rules for the buyer’s country). No Stripe or paid API is used.

## Sandbox (do this first)
1. At developer.paypal.com, open **Apps & Credentials → Sandbox** and create a REST app.
2. Copy the Client ID and Secret into **PayPal Settings** (or into the `ESPCP_PAYPAL_*` constants).
3. In the app, add a webhook to the URL shown on the settings page (`/wp-json/course-platform/v1/paypal/webhook`) with these events:
   `CHECKOUT.ORDER.APPROVED, PAYMENT.CAPTURE.COMPLETED, PAYMENT.CAPTURE.PENDING, PAYMENT.CAPTURE.DENIED, PAYMENT.CAPTURE.DECLINED, PAYMENT.CAPTURE.REFUNDED, PAYMENT.CAPTURE.REVERSED, CUSTOMER.DISPUTE.CREATED, CUSTOMER.DISPUTE.RESOLVED`.
   Copy the Webhook ID into the settings.
4. Enter your sandbox business account’s merchant ID in **Merchant ID**. Captures paid to any other account are then rejected.
5. Click **Test connection**.
6. Buy a package with a sandbox personal account, using PayPal and also a card. Check that:
   - the order is Paid;
   - access works;
   - the invoice PDF and email arrive;
   - a refund from the order page revokes access and creates a credit note;
   - the webhook events appear on the order page as “processed”.

## Going live (requires business approval)
- Create a **Live** app and webhook, enter the live credentials, set Environment to **Live** and tick **Live payments approved**. Until both are set, the plugin stays on sandbox.
- Re-run one small real purchase and refund it.

## How payments are trusted
- Prices, tax and totals are calculated only on the server, and the browser never sends an amount.
- Access is granted only after the server:
  1. captures the payment (or receives a signature-verified webhook);
  2. re-reads the capture from PayPal;
  3. confirms the PayPal order id, `custom_id`, currency, exact amount and merchant.
- Capture, refund and create calls use PayPal-Request-Id idempotency keys. Every step is guarded by database locks and unique keys, so a double click, a browser retry and a webhook arriving together cannot double-grant.
- If the outcome is unclear (timeout or PayPal 5xx), the order becomes **Capture uncertain**. The reconciler checks it every 5 minutes; **Check payment with PayPal now** on the order page does the same on demand.
