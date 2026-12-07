=== ShelfPulse ===
Contributors: abdullahalshoyeb
Tags: amazon affiliate, affiliate links, comparison table, product box, monetization
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Open-source Amazon affiliate product boxes, comparison tables, geo-tags, ASIN link health scanner & cookieless click telemetry — zero PA-API required.

== Description ==

**ShelfPulse** is a lightweight, zero-bloat open-source **Amazon Affiliate & Comparison Table plugin** designed as a fast alternative to heavy paid suites like AAWP, Lasso, and AmaLinks Pro — without requiring PA-API 5.0 credentials or external tracking SaaS subscriptions.

Built around real-world high-converting publisher workflows, ShelfPulse gives affiliate sites clean conversion blocks, geo-localized Store Tags, automated ASIN health auditing, and cookieless outbound click telemetry.

### Key Capabilities

* **5 High-Converting Responsive Blocks (Shortcodes):**
  * `[shelfpulse_box id="ASIN"]` — Product showcase card with badge, spec list, price hint, and `rel="sponsored"` CTA button.
  * `[shelfpulse_picks ids="ASIN1,ASIN2,ASIN3"]` — 3-column Quick-Picks buyer grid.
  * `[shelfpulse_compare ids="ASIN1,ASIN2,ASIN3"]` — Responsive comparison matrix table with highlighted editor pick row.
  * `[shelfpulse_verdict id="ASIN"]` — Editorial Pros & Cons buyer verdict box.
  * `[shelfpulse_bom ids="ASIN1,ASIN2"]` — Compact Bill-of-Materials checklist.
* **No PA-API Required:** Populate ASINs directly inside the visual ShelfPulse Catalog or inline shortcode attributes — never break when API rate limits throttle.
* **Geo-Localized Amazon Store Tags (`US/UK/CA/DE/FR/ES/AU/IN/JP`):** Automatically switch outbound `/dp/{ASIN}/` destinations and Associate store tags by visitor browser locale.
* **Subtag Conversion Attribution (`ascsubtag`):** Appends clean `ascsubtag` parameters identifying the conversion slot (`box`, `picks`, `compare`, `verdict`, `bom`) and source post ID.
* **Automated ASIN & Link Compliance Scanner:** Scans published posts for bare Amazon links missing `tag=`, missing `rel="sponsored"`, malformed 10-character ASINs, or broken CDN images — with **1-Click Auto-Repair** right in WP-Admin.
* **Cookieless Aggregate Click Telemetry:** Logs daily ASIN and placement slot click counts to an indexed database table via `navigator.sendBeacon()` with zero IP addresses, zero cookies, and zero PII.

== Frequently Asked Questions ==

= Do I need Amazon PA-API keys to use ShelfPulse? =
No. ShelfPulse renders product boxes, Quick Picks grids, comparison tables, and canonical `/dp/{ASIN}/` links directly from your structured catalog or shortcode attributes with zero API downtime.

= Does ShelfPulse add rel="sponsored" automatically for SEO compliance? =
Yes. Every shortcode CTA includes `rel="sponsored noopener noreferrer"`, and the optional content filter automatically repairs bare `amazon.*` links in your existing posts.

= Is ShelfPulse GDPR compliant? =
Yes. Click telemetry stores only aggregate daily totals (`hit_date`, `asin`, `slot`, `post_id`, `clicks`) with zero IP addresses, cookies, or personal identifiers.

= Does it slow down Core Web Vitals (LCP / INP)? =
No. Frontend CSS and beacon JS are less than 5 KB combined and only enqueue on pages that actually render a ShelfPulse shortcode.

== Screenshots ==

1. ShelfPulse Affiliate Studio hero dashboard with Link Compliance ring and 30-day telemetry KPIs.
2. Product Catalog editor and live 1-click Shortcode Builder.
3. ASIN Health Compliance Scanner with 1-Click Auto-Repair Tag actions.
4. Responsive Comparison Table and Quick Picks frontend showcase cards.

== Changelog ==

= 1.2.1 =
* Standardized direct check_ajax_referer verification and wp_unslash input handling across all Studio AJAX handlers.

= 1.2.0 =
* Added [shelfpulse_cta id="ASIN"] compact conversion pill button shortcode and [shelfpulse_sticky id="ASIN"] mobile/desktop sticky bottom product deal bar.
* Added premium studio card lift styling and responsive comparison highlights.

= 1.1.0 =
* Added Bulk JSON Catalog Importer so editors can import curated Amazon ASIN arrays in one click.
* Added live catalog search/filter bar for instant ASIN and badge lookup.
* Improved WP-Admin mobile and tablet responsiveness (`<= 782px`) with single-column studio grid stacking.

= 1.0.0 =
* Initial open-source release featuring Catalog Manager, 5 shortcodes, Geo Storefront routing, ASIN & image CDN Health Scanner, 1-click tag repair, and cookieless click telemetry charts.
