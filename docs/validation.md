# Acceptance record

## Completed before database connection

- Original repo read only; new Git remote checked as `fdhwkng/petfriend-wordpress` before push.
- New Vercel project `prj_ozML9xs25OVqMMRKi9qwb7eHPxM0` created separately, linked only to the new repository.
- Dedicated MySQL-compatible TiDB Starter test instance created in Frankfurt with $0 monthly spend cap.
- Dedicated Blob media store created and connected only to the new Vercel project.
- WordPress and WooCommerce release archive hashes checked; local build succeeds.
- Custom PHP files pass PHP 8.3 syntax checks.
- Configuration guard returns 503 and no-store/noindex instead of accepting checkout without a database.
- Deployed Node adapter verified over HTTPS: branded configuration page responds 503 immediately with private/no-store and noindex headers; logo responds 200. The earlier Lambda invocation incompatibility was corrected. This is configuration verification, not commerce acceptance.
- Dedicated `petfriend_wordpress_test` schema created successfully in TiDB's SQL editor; database name, user and TLS host stored encrypted on the new Vercel project. Initial database password creation is pending the account owner's manual action.

## Pending — do not report as passed

1. Create database credentials securely and configure encrypted new-project environment variables.
2. Install WordPress; activate the custom theme and WooCommerce using the admin setup page.
3. Import fixture products with real persistent attachment uploads.
4. Add a new product through **Products → Add new**; upload a fresh image, set price 12.34 AZN, stock 3, publish.
5. Confirm catalog and product page show the new price, stock and image. Change price and stock in the panel; verify immediate frontend updates.
6. Add two units to cart; reload and navigate; confirm totals and cart session survive. Verify an independent browser session starts empty.
7. Place a cash-on-delivery test order using synthetic `example.test` contact details. Confirm the WooCommerce panel shows the matching order number, items, totals, shipping and address. Confirm stock decrements and repeat submission does not produce duplicate orders.
8. Verify stock exhaustion prevents overselling; invalid checkout fields show errors without creating an order.
9. Upload a new JPEG/PNG through Media Library and a product image through Products. Fetch originals and generated sizes after cold start and a new deployment.
10. Verify cart and order persistence after cold start/redeploy, separate carts under concurrent requests, administrator login, and clean runtime logs.
11. Mark ServerlessWP suitable only after these checks pass; otherwise implement and retest the separate PHP-hosting fallback.

No successful live cart, checkout, order, stock or media acceptance claim has been made in this record yet.
