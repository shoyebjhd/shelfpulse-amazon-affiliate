=== EOSITE ShelfDeck – Affiliate Product Cards & Link Cloaker ===
Contributors: abdullahalshoyeb
Tags: affiliate, product box, comparison table, link cloaker, gutenberg block
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.6.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Responsive Gutenberg affiliate product cards, comparison tables, pros/cons verdicts, branded /go/ link cloaking & cookieless click analytics.

== Description ==

**EOSITE ShelfDeck – Affiliate Product Cards & Link Cloaker** empowers content publishers, product reviewers, SaaS comparison blogs, and niche editorial sites to build high-converting affiliate product showcases for **any affiliate network or merchant**—with native **Gutenberg Block Editor** support, branded `/go/{slug}` link cloaking, automatic FTC compliance, and cookieless click analytics.

Unlike heavy API-locked affiliate suites, ShelfDeck requires **zero third-party API keys**, loads **zero CSS or JS on pages without ShelfDeck blocks/shortcodes**, and works identically with direct affiliate URLs or optional 9-region storefront ASIN routing.

### Ideal Use Cases

* **Buying Guides & Product Reviews:** Insert responsive product cards, multi-item Quick-Picks grids, Editor's Choice comparison tables, and Pros/Cons verdict boxes directly inside the WordPress Block Editor using the native **EOSITE ShelfDeck Product Showcase** block.
* **Multi-Network Affiliate Publishing:** Manage direct partner URLs across SaaS referral programs, direct merchant networks, and optional geo-localized 10-character storefront ASINs from one centralized catalog.
* **Clean Branded Redirects & Link Maintenance:** Route every outbound CTA through `/go/{slug}` (or custom `/out/`, `/visit/` prefix) with `HTTP 307`/`302`/`301` and `X-Robots-Tag: noindex, nofollow` so changing a merchant URL updates every article automatically in one place.
* **GDPR-Friendly Revenue Attribution:** Measure which placement (`box`, `picks`, `compare`, `verdict`, `cloak`) drives the highest outbound click volume with zero cookies, zero IP logging, and zero third-party analytics bloat.

### Key Capabilities

* **CSV & JSON Catalog Bulk Import/Export (New in 2.6.0):** Export your entire affiliate product catalog as formula-injection-safe RFC 4180 CSV (`admin_post_eosite_sgrd_export_csv`) or JSON (`GET /eosite-sgrd/v1/export-catalog`), and bulk-import or merge products from CSV (`POST /eosite-sgrd/v1/import-csv`).
* **Scheduled Weekly Broken Affiliate Link & 404 Thumbnail Digest (New in 2.6.0):** Optionally enable a weekly WP-Cron audit (`eosite_sgrd_weekly_audit`) that emails a concise summary whenever posts lack `rel="sponsored"` attributes or catalog thumbnails return HTTP 404/errors.
* **Native Gutenberg Block (`eosite-shelfdeck/product-showcase`):** Add responsive Product Boxes, Quick-Picks Grids, Comparison Tables, or Editorial Verdict boxes visually inside the WordPress Block Editor (`block.json` API v3) with InspectorControls for Layout, Product IDs, Editor's Choice highlight, Storefront Region, and Section Heading, rendered dynamically via server-side PHP.
* **4 Responsive Shortcodes (Conditionally Enqueued):**
  * `[eosite_sgrd_box id="slug"]` — Feature-rich product card with badge, lazy-loaded image, bullet specs, price/rating, and sponsored CTA button.
  * `[eosite_sgrd_picks ids="a,b,c"]` — Responsive Quick-Picks multi-column showcase grid.
  * `[eosite_sgrd_compare ids="a,b,c" highlight="a"]` — Mobile-responsive comparison table with highlighted Editor's Choice row.
  * `[eosite_sgrd_verdict id="slug"]` — Dual-column Pros & Cons editorial verdict summary.
* **Branded `/go/{slug}` Link Cloaker:** Configurable URL prefix (`go`, `out`, `visit`), HTTP `307`/`302`/`301` status selection, automatic `X-Robots-Tag: noindex, nofollow` headers, and built-in outbound click tracking.
* **9-Region Auto Geo Routing & Automatic FTC Disclosure:** Optionally route 10-character ASINs automatically across `US`, `UK`, `CA`, `DE`, `FR`, `ES`, `IT`, `AU`, and `JP` storefronts using visitor `Accept-Language` headers (or pin a specific store per product), automatically append `rel="sponsored noopener noreferrer"`, and print a customizable FTC disclosure once per page.
* **Zero-Cookie 90-Day Aggregate Click Telemetry:** Captures lightweight `navigator.sendBeacon()` outbound clicks stored strictly as daily aggregate totals (`date`, `product_slug`, `slot`, `count`)—zero cookies, zero IP addresses, zero personal data, and zero custom database tables.
* **Affiliate Link Compliance & Product Thumbnail Auditor:** Scans published posts for missing `rel="sponsored"` attributes or uncataloged shortcode/block IDs, with optional HTTP `HEAD` verification on product image URLs and WP-CLI automation.

### WP-CLI & REST API Reference

Audit affiliate link compliance or probe catalog thumbnail health from SSH:

`wp eosite-sgrd audit`
`wp eosite-sgrd audit --probe-images`

Authenticated admin REST routes live under `eosite-sgrd/v1` (`/settings`, `/product`, `/product-delete`, `/audit`, `/export-catalog`, `/import-csv`) plus public cookieless beacon endpoint `POST /wp-json/eosite-sgrd/v1/hit`.

== External services ==

By default, ShelfDeck runs 100% locally. It makes outbound HTTP requests (`wp_safe_remote_head()`) **only if** an administrator explicitly enables **Also HTTP HEAD probe external product thumbnails** inside **Tools -> ShelfDeck Affiliate -> Link Compliance Audit** (or runs `wp eosite-sgrd audit --probe-images`).

* **What data is sent:** Only a standard HTTP `HEAD` request to each external product thumbnail image URL you saved in your catalog to verify it returns HTTP 200. No personal user data or site data is transmitted.
* **Service policies:** Governed by the respective CDN or merchant hosting the thumbnail URLs you configured.

== Installation ==

1. Upload the `eosite-shelfdeck-affiliate` folder to `/wp-content/plugins/` or install the ZIP via **Plugins -> Add New -> Upload Plugin**.
2. Activate and open **Tools -> ShelfDeck Affiliate**.
3. Create your first products in **Catalog & Product Editor**, configure your `/go/` prefix and FTC disclosure under **Cloaker & Disclosures**, and save permalinks cleanly.
4. Insert the **EOSITE ShelfDeck Product Showcase** block in the Block Editor (or paste any `[eosite_sgrd_*]` shortcode) into posts and pages.

== Frequently Asked Questions ==

= Does ShelfDeck work in the Gutenberg Block Editor? =
Yes. Search for **EOSITE ShelfDeck Product Showcase** in the Block Inserter to pick your layout (`Product Box`, `Quick-Picks Grid`, `Comparison Table`, or `Pros/Cons Verdict`), enter product slugs, set an optional Editor's Choice highlight, and preview live settings right in the sidebar.

= Does ShelfDeck load CSS or JavaScript on pages without product boxes? =
No. Both `front.css` and the minimal `sendBeacon` click script enqueue conditionally strictly when a ShelfDeck block or shortcode renders on the page.

= Does ShelfDeck require third-party affiliate API keys? =
No. You can enter any direct affiliate partner URL (from any affiliate network) or optional 10-character ASIN directly in your catalog with zero API credentials required.

= How does multi-region geo routing work? =
When a product uses an ASIN and its per-product store selector is left on **Auto Geo-Route**, ShelfDeck inspects the visitor's `Accept-Language` header to route them cleanly to the matching regional storefront (`UK`, `CA`, `DE`, `FR`, `ES`, `IT`, `AU`, `JP`, or default `US`) using your configured regional affiliate tag.

= Does click tracking store cookies or visitor IP addresses? =
No. ShelfDeck increments anonymous daily aggregate counters (`date`, `product_slug`, `slot`, `count`) retained for 90 days—requiring zero cookie consent banners for click measurement.

= Are cloaked `/go/` links safe for SEO and Google guidelines? =
Yes. Every cloaked `/go/{slug}` response emits `X-Robots-Tag: noindex, nofollow`, and all rendered CTA buttons include `rel="sponsored noopener noreferrer"` automatically.

= Can I change my cloaked link prefix from `/go/` to `/out/` or `/visit/`? =
Yes. Update **Cloaked Link Prefix** under **Cloaker & Disclosures** and save; ShelfDeck automatically flushes rewrite rules cleanly.

= What happens to my catalog or redirects if I update a merchant URL? =
Updating a product's affiliate URL inside **Tools -> ShelfDeck Affiliate** immediately updates every product card, comparison table, Gutenberg block, and `/go/{slug}` link sitewide without editing individual blog posts.

== Screenshots ==

1. EOSITE ShelfDeck Studio showing Catalog KPIs, Product Editor, and reusable Cloaked Links & Shortcodes.
2. Zero-Cookie 30-Day Outbound Click Telemetry broken down by product and placement slot.
3. Affiliate Link Compliance & Product Thumbnail Health Audit panel.
4. Branded Link Cloaker prefix, multi-region storefront defaults, and automatic FTC disclosure settings.

== Changelog ==

= 2.6.1 =
* Renamed plugin display name & slug to **EOSITE ShelfDeck – Affiliate Product Cards & Link Cloaker** (`eosite-shelfdeck-affiliate`) to avoid WordPress.org name overlap.

= 2.6.0 =
* Added pure in-memory RFC 4180 CSV & JSON catalog export (`admin_post_eosite_sgrd_export_csv` and `GET /eosite-sgrd/v1/export-catalog`) with spreadsheet formula-injection neutralization.
* Added bulk CSV catalog import (`POST /eosite-sgrd/v1/import-csv`) using `str_getcsv()` in-memory, plus Studio UI upload/paste workflow.
* Added optional weekly WP-Cron broken affiliate link (`rel="sponsored"`) & 404 thumbnail audit digest (`eosite_sgrd_weekly_audit`).

= 2.5.0 =
* Added native **Gutenberg Block (`eosite-shelfdeck/product-showcase`)** using `block.json` API v3 (`blocks/shelfdeck/block.json` + `blocks/shelfdeck/index.js`) with dynamic server-side PHP rendering across all 4 layouts (`box`, `picks`, `compare`, `verdict`).
* Fixed product normalization so leaving a product's regional storefront blank preserves dynamic `Accept-Language` auto geo-routing cleanly.
* Expanded WordPress.org SEO documentation, Gutenberg setup instructions, and FAQs; verified full WordPress 7.1 + PHP 8.3 Plugin Check compliance.

= 2.4.0 =
* Re-architected as modular **EOSITE ShelfDeck – Affiliate Product Cards & Link Cloaker** (`eosite-shelfdeck-affiliate`) with unified `eosite_sgrd_` prefixing and REST API (`eosite-sgrd/v1`).
* Added universal custom merchant URL support alongside optional 9-region ASIN routing, branded `/go/{slug}` link cloaker with `X-Robots-Tag: noindex, nofollow`, cookieless 90-day daily aggregate click storage, and `wp_safe_remote_head()` image audits.

= 1.2.1 =
* Initial product boxes, comparison tables, buyer verdicts, and link health scanner.

== Upgrade Notice ==

= 2.6.0 =
Adds CSV/JSON catalog bulk import & export plus optional weekly WP-Cron broken affiliate link and 404 thumbnail email digest.

= 2.5.0 =
Adds the native Gutenberg Product Showcase Block (`eosite-shelfdeck/product-showcase`), fixes auto geo-routing defaults, and verifies full WordPress 7.1 compatibility.
