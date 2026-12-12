# Acceptance record — 2026-12-12

## Deployment and isolation

- Store: https://petfriend-wordpress.vercel.app
- Repository: https://github.com/fdhwkng/petfriend-wordpress
- Only the new repository receives commits and pushes. The original source was read at commit `9c387742a4f0cf44153ca3bf774462bbcc17d570`; its branches, PRs, deployment settings, petfriend.az and Cloudflare DNS were not changed.
- New Vercel project `prj_ozML9xs25OVqMMRKi9qwb7eHPxM0` connects only to `fdhwkng/petfriend-wordpress`.
- WordPress and WooCommerce run on Vercel through ServerlessWP. PHP hosting fallback was not provisioned: replacing incompatible TiDB with real MySQL resolved the native reservation failure.
- Dedicated Railway project `petfriend-wordpress-test`, persistent MySQL volume, database `railway`, prefix `pfwp_test_`. No live store database is used.
- Railway shows a 30-day / $5 trial. No paid subscription was activated. Continued availability depends on maintaining hosting after the trial; this is not a permanent free hosting promise.
- Public Blob store `petfriend-wordpress-test-media` connects only to this project. Media URLs use its CDN directly.

## Passed

- Pinned official WordPress/WooCommerce archive hashes, local build, custom PHP lint and three Node adapter checks (missing configuration, duplicate WooCommerce form fields, exact multipart bytes).
- Administrator login; administrator product creation: product 20, SKU `PF-ACCEPTANCE-20261212`, price 12.34 AZN, stock 3, published in the normal product editor.
- Twenty source fixture products and their photos imported as real WooCommerce products and WordPress attachments. Fixture stocks are synthetic, initially 10 each.
- Native browser cart with two units, correct 24.68 AZN total, free shipping, navigation/reload persistence and a separate administrator session with an empty cart. Cart persisted across deployments and the database migration.
- Empty checkout validation reported required fields before order submission.
- Guest cash-on-delivery checkout with synthetic `example.test` contact details completed successfully: **order 241761**, 2 units, 24.68 AZN. Thank-you page confirmed its number, items, delivery and payment method.
- WooCommerce administrator order page shows **Processing**, matching item/quantity/total and native stock-reduction note **3 → 1**. No manual status change or custom order replacement was used. Exactly one processing order exists for the controlled synthetic checkout.
- Subsequent normal admin edit changed product 20 to **13.45 AZN / stock 4**. The anonymous product page immediately displayed both values without redeploying.
- Category menu expands; Quşlar category displays its matching product. Home, catalog and product routes render Petfriend branding and photos.
- Standard administrator media upload completed earlier (attachment 44); its attachment metadata and original persisted through deployment and database migration. CDN HEAD after migration returned 200, image/jpeg, 125420 bytes. The unrelated user-selected image was not made a product photo.
- Imported product photos render from Blob CDN with nonzero natural dimensions in Chrome. Originals remain accessible independently of function disk lifetime.
- MySQL TLS uses a dedicated CA, a hostname-matching certificate, and verification enabled. Both PHP mysqli and Node mysql2 connection checks negotiated TLS_AES_128_GCM_SHA256. The app user requires SSL and has database-scoped privileges without FILE/global/user-management privileges. Temporary CA bootstrap copies were removed.
- WooCommerce-shaped concurrent stock reservation probe: two separate connections attempted one unit each against stock 1. MySQL returned affectedRows 1 and 0; exactly one unit was reserved. Temporary probe tables were removed.

## Rejected trial and limits

- TiDB initially failed native LOCK IN SHARE MODE. Enabling shared-lock promotion still let two concurrent reservations consume stock 1. TiDB is rejected; the plugin keeps checkout closed for tidbcloud.com hosts. The 52 test tables / 1321 rows were migrated to real MySQL.
- TiDB trial order 62 remains pending as diagnostic history; it is not counted as a successful checkout.
- The Chrome automation extension blocks new local-file selection until file-URL access is enabled. A repeat automated chooser attempt is not counted as another successful upload. The prior normal manual upload and authenticated fixture media uploads are the actual upload evidence.
- Media upload limit is 3.5 MB to leave multipart overhead under the 4 MB Vercel adapter guard. Larger files require resizing before upload.
- Cash on delivery is a test method; real card payment, fulfilment, transactional email, high traffic and long-running scheduled jobs are not tested. Outgoing email is suppressed in staging.
- This is a working test store, not production certification. Maintain the MySQL hosting and renew its custom TLS certificate before 2027-12-12. See README for environment and deployment details.
