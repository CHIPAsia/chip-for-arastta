# Threat model: CHIP for Arastta
<!-- threat-model-format: 1 -->

## System
CHIP for Arastta is an Arastta 1.6.x payment gateway module written in PHP. It runs inside a merchant's Arastta storefront and admin, creates hosted CHIP Collect purchases from the shopper's checkout session, handles CHIP success redirects and signed success callbacks, and exposes an admin settings screen and `chip_report` table of purchases. There are no repository build or deploy workflows in this source tree.

## Principals
- P1 Shopper or unauthenticated visitor: controls checkout form/order data and can issue arbitrary public HTTP requests to the storefront, callback, and redirect routes.
- P2 CHIP payment gateway: controls webhook bodies verified with RSA signature verification; API responses are authenticated by TLS and the bearer secret key. Trusted for purchase status, reference, and amount for the configured brand.
- P3 Arastta administrator: configures the gateway settings, credentials, order statuses, and views the CHIP report through the admin UI.
- P4 Other storefront users or visitors on the same site: cannot see admin settings or another shopper's order/session.
- P5 Repository contributor (assumed): changes code outside the deployed store; deployment controls are outside this repository.

## Assets
- A1 CHIP secret key: disclosure allows creating or refunding CHIP payments and fetching the merchant public key against the merchant account.
- A2 Order payment status and history: marking an unpaid order paid can trigger fulfilment, downloads, emails, or revenue reporting.
- A3 Shopper personal and order data: names, email addresses, phone numbers, addresses, order notes, and totals.
- A4 Admin gateway settings and report data: credentials, status mappings, whitelist, and purchase records.

## Wanted
- W1 An unauthenticated caller marks an order paid or changes another customer's order through the callback or redirect routes without a valid CHIP signature or a matching purchase/order binding. Where: S2. (assumed)
- W2 An unauthenticated caller reads or changes another shopper's order or gateway report data through public checkout/redirect/callback requests. Where: S1, S2. (assumed)
- W3 Shopper or admin input reaches SQL, HTML/script output, outbound HTTP, or a redirect without required validation, escaping, authorization, or nonce checks. Where: S1, S2, S3. (assumed)
- W4 Merchant credentials or shopper data are disclosed through output, logs, error messages, database rows, or API client behavior, including certificate verification failures. Where: S1, S2, S3. (assumed)
- W5 A race, replay, or failed lock between the callback and redirect paths causes duplicate or inconsistent order status or report status. Where: S2. (assumed)

## Not wanted
- N1 None stated by the repository owners for this first draft.

## Validation
- V1 A finding names the lower-trust principal, the request or input they control, the exact file and symbol on the path, the missing or bypassed control, and the concrete order, credential, or data outcome.
- V2 Source review is read-only. State assumptions where Arastta core, PHP/OpenSSL, a web server, or deployed settings are outside this repository; do not treat an unverified deployed setting as a fact.
- V3 An order-state finding must point to the code that changes status and the input that reaches it; a theoretical weakness with no reachable path is a lead, not a confirmed finding.

## Surfaces
### S1 Checkout and CHIP purchase creation
- paths: `catalog/controller/payment/chip.php`, `catalog/model/payment/chip.php`, `catalog/view/theme/default/template/payment/chip.tpl`
- reached by: P1, P2
- input: Arastta checkout session (`order_id`, `payment_method`, `chip` session data), order/customer/product fields, configured currency and gateway settings, payment-method whitelist, CHIP API purchase response.
- invariants:
  - I1 A CHIP purchase is created only for the shopper's current order and payment method, using the session order totals and configured CHIP credentials. Enforced: `ControllerPaymentChip::create_purchase`, `ModelPaymentChip::create_purchase`.
  - I2 Checkout requires MYR (or an explicitly enabled MYR conversion), resolves the configured whitelist, and throttles (session-only, five attempts per ten minutes) and reuses an existing pending purchase only while the session still holds its checkout URL and the amount matches. Enforced: `create_purchase`, `resolve_payment_method_whitelist`, `getReportByOrderId`.
  - I3 Outbound CHIP API requests verify TLS certificates and send the secret key only in the Authorization Bearer header. Enforced: `ModelPaymentChip::call`, `request`.
- sinks: CHIP API purchase creation/status lookup, `chip_report` insert, session purchase state, browser redirect to `checkout_url`.

### S2 Webhook callback and browser redirect handlers
- paths: `catalog/controller/payment/chip.php`
- reached by: P1 (public Arastta routes), P2 (signed webhook)
- input: raw `php://input` JSON, `HTTP_X_SIGNATURE`, stored CHIP general public key, route parameters, and `session->data['chip']` purchase/order values.
- invariants:
  - I1 `success_callback` verifies `X-Signature` against the stored CHIP public key with RSA-SHA256 before updating an order (and only processes a verified `paid` purchase). Enforced: `ControllerPaymentChip::success_callback`.
  - I2 Callback and redirect handlers bind the CHIP purchase to the store order by reference, purchase id against that purchase's `chip_report` row, and stored MYR amount; currency, brand, and test mode are checked when present. Enforced: `purchase_matches_order`, `success_callback`, `success_redirect`, `cancel_redirect`, `failure_redirect`.
  - I3 Browser redirect handlers require the shopper's session purchase state and verify the purchase status through the CHIP API before completion/cancel/failure changes. Enforced: `success_redirect`, `cancel_redirect`, `failure_redirect`.
- sinks: order history/status writes, `chip_report` status updates, session unset, redirect to checkout success/failure, lock acquisition/release.

### S3 Admin settings, credentials, and purchase report
- paths: `admin/controller/payment/chip.php`, `admin/model/payment/chip.php`, `admin/view/template/payment/chip.tpl`, `admin/view/template/payment/chip_report.tpl`
- reached by: P3, P1 (if admin routes are reachable without permission)
- input: admin POST settings fields, `token`, `page`, gateway settings, install/uninstall route requests, report query rows.
- invariants:
  - I1 Admin settings changes require the Arastta `modify` permission for `payment/chip`; install/uninstall actions require `modify` on `extension/payment` (the route permission checked by Arastta core during install/uninstall). Enforced: `ControllerPaymentChip::validate`, `install`, `uninstall`.
  - I2 The CHIP API client sends the secret key only in the Authorization header and verifies TLS certificates. Enforced: `ModelPaymentChip::call`, `request`.
  - I3 Admin output and report rows are escaped for their HTML context, and report queries use bounded pagination. Enforced: `getReport`, templates.
- sinks: Arastta settings save, CHIP public-key fetch, `chip_report` table creation/drop/query, admin HTML output, admin redirects.

## Global invariants
- G1 Only a CHIP webhook that passes RSA verification, or a redirect path that verifies the CHIP purchase status, may mark an order paid. Enforced: `ControllerPaymentChip::success_callback`, `success_redirect`.
- G2 The CHIP secret key is sent only in the outbound Authorization header and is not disclosed in public output, logs, or report rows. Enforced: `ModelPaymentChip::call`, `request`.
- G3 CHIP API TLS connections verify the remote certificate and host. Enforced: `ModelPaymentChip::request`.
