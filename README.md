# Petfriend WordPress + WooCommerce

Isolated test store for Petfriend.az. All commits and deployments belong to **fdhwkng/petfriend-wordpress**. The original **fdhwkng/petfriend** repository was read only, pinned at `9c387742a4f0cf44153ca3bf774462bbcc17d570`. No original branches, PRs, Vercel configuration, petfriend.az domain or Cloudflare DNS records were modified.

## Architecture

- WordPress 7.2 + WooCommerce 11.3.2, running in ServerlessWP 0.7.3 on Vercel / Node 22 / Frankfurt.
- Dedicated TiDB Cloud Starter MySQL-compatible test instance: `petfriend-wordpress-test`, Frankfurt. Monthly spending limit: **$0**, throttles at the free quota.
- Dedicated public Vercel Blob store: `petfriend-wordpress-test-media`. Uploads persist via the ServerlessWP stream wrapper. Vercel OIDC / the project-scoped Blob environment authorizes writes.
- Custom PHP theme uses Petfriend's original logo, blue `#8faac2`, white, orange `#f47321`, category artwork, hero and original product photos.
- Native WooCommerce products, price/stock CRUD, cart sessions, checkout, cash-on-delivery test gateway, shipping and order administration. No client-side replacement order store.
- Staging environment: noindex, outgoing email suppressed, test banner, test stock. Prices are copied from the source snapshot without silently correcting unusual source values.
- No page or API caching for dynamic WordPress responses. Product and stock changes are visible without a redeploy. Each preview must use its own database before checkout tests; no database credentials are attached to previews by default.

## Build

```sh
npm ci
npm test
npm run build
```

`scripts/build.mjs` downloads pinned WordPress/WooCommerce releases from their official sources, verifies SHA-256 checksums, and assembles generated `wp/`. Only theme, MU plugins, configuration, fixtures and build scripts are versioned. The default upstream themes and unused example plugins are omitted. WordPress/WooCommerce updates require a reviewed version/checksum change and redeploy. Plugins and themes are managed in Git because serverless local disk is temporary.

## Environment and installation

Use the new project's encrypted/sensitive Vercel environment variables for `DATABASE`, `USERNAME`, `PASSWORD`, `HOST`, and `WP_AUTH_SEED`. `HOST` includes `:4000` for TiDB. Use a dedicated test database, **never the existing Petfriend database**. `TABLE_PREFIX=pfwp_test_`. TLS is required. Keep `WP_HOME` equal to the stable new `.vercel.app` URL. `WP_AUTH_SEED` is a persistent cryptographically random secret of at least 32 characters; changing it invalidates sessions.

The Blob store must only connect to this new project. Configure `SERVERLESSWP_STREAM_PROVIDER=vercel-blob`, `SERVERLESSWP_STREAM_VERCEL_ACCESS=public`, and `SERVERLESSWP_STREAM_VERCEL_STORE_ID` for that store. The entrypoint refuses all store requests with 503 until required configuration exists, preventing unauthenticated WordPress installation while the database is disconnected.

After the database connection is complete, install WordPress with the desired administrator account. Open **Tools → Petfriend quraşdırma** and run setup. The nonce-protected, administrator-only setup activates WooCommerce, creates Azerbaijani pages and settings, then imports the 20 source products and images in resumable per-product requests. Imports use `PF-TEST-` SKUs to avoid duplicates, and do not overwrite later administrator edits. Fixture stock is explicitly **10 per product**, not a representation of live stock. Photos become real WordPress attachments in the separate persistent Blob store.

## Acceptance checks

See [docs/validation.md](docs/validation.md). A successful Vercel build alone is **not** WooCommerce acceptance. Cart isolation, stock updates, order persistence, media upload, cold starts and redeploy persistence must all pass against the dedicated MySQL test database. If this runtime fails those checks, move WordPress/WooCommerce to persistent PHP hosting with MySQL and media storage, then deploy the storefront on Vercel. Do not claim the fallback has been installed before it is provisioned and tested.

## Provenance and licenses

Petfriend brand assets and product snapshot were copied at the owner's request on 2026-12-12. Source repository remains read only. ServerlessWP loaders originate from upstream commit `e74dee7aa848abaed678a2f2439791a3dcbe35cf`; see [ServerlessWP](https://github.com/mitchmac/ServerlessWP). WordPress and WooCommerce retain their bundled licenses. Custom project code uses GPL-3.0-or-later, included in `LICENSE`.
