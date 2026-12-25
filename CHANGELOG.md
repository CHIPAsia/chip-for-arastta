# Changelog

## 1.0.1 - 2026-12-25

### Security

- Enabled TLS certificate and host verification for the catalog and admin CHIP API clients.
- Bound webhook and redirect payments to the local order by reference, purchase id against the `chip_report` row, stored MYR amount, and (when present) currency, brand, and test mode.
- Added CHIP API state checks for cancel/failure redirects and paid-order guards under order-scoped locks.
- Required `modify` permission on `extension/payment` for install/uninstall.
- Escaped settings, instructions, and report output to prevent stored XSS and avoid double-encoding.
- Throttled `create_purchase` and reused matching pending purchases.
- Added draft `THREAT-MODEL.md` and excluded it from release archives.

## 1.0.0

- Initial release.
