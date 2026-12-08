# EOSITE ShelfGrid – Affiliate Product Cards & Link Cloaker

[![Plugin CI](https://github.com/shoyebjhd/shelfpulse-amazon-affiliate/actions/workflows/ci.yml/badge.svg)](https://github.com/shoyebjhd/shelfpulse-amazon-affiliate/actions/workflows/ci.yml)
![WordPress 6.2–7.1](https://img.shields.io/badge/WordPress-6.2%E2%80%937.1-21759b?style=flat-square)
![PHP 7.4–8.3](https://img.shields.io/badge/PHP-7.4%E2%80%938.3-777bb4?style=flat-square)
![License GPLv2+](https://img.shields.io/badge/License-GPLv2%2B-10b981?style=flat-square)
![Release v2.6.0](https://img.shields.io/badge/Release-v2.6.0-6366f1?style=flat-square)

Gutenberg affiliate showcase cards, tables & verdicts with branded /go/ cloaking, bulk CSV/JSON catalog import/export & weekly broken link digest.

- **Direct WordPress Install ZIP (v2.6.0):** [eosite-shelfgrid-affiliate.zip](https://github.com/shoyebjhd/shelfpulse-amazon-affiliate/releases/latest/download/eosite-shelfgrid-affiliate.zip)
- **Try Live in Browser (WordPress Playground):** [Launch Interactive Demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/shoyebjhd/shelfpulse-amazon-affiliate/main/.wordpress-org/blueprints/blueprint.json)
- **EOSITE Open-Source Hub & Companion Tools:** [https://eosite.com/open-source/#eosite-shelfgrid-affiliate](https://eosite.com/open-source/#eosite-shelfgrid-affiliate)
- **Plugin Slug / Text Domain:** `eosite-shelfgrid-affiliate`
- **Author:** [Abdullah Al Shoyeb](https://eosite.com/about/) (`@abdullahalshoyeb` / `@shoyebjhd`)

## Highlights in v2.6.0

- In-Memory Bulk CSV & JSON Catalog Import/Export (`str_getcsv`, zero `fopen()`) and Scheduled Weekly Broken Affiliate Link Digest
- Native Gutenberg Product Showcase Block (`block.json` API v3), `/go/{slug}` cloaking, `rel="sponsored"`, FTC disclosures & 9-region ASIN geo-routing
- GitHub Actions PHP 7.4–8.3 CI + CORS-safe WordPress Playground (`git:directory`) live demo blueprint
- WordPress 7.1 + PHP 8.3 verified: 0 PCP errors, 0 warnings

## Quick Installation

1. Download the ready-to-install ZIP from the [Latest Release](https://github.com/shoyebjhd/shelfpulse-amazon-affiliate/releases/latest/download/eosite-shelfgrid-affiliate.zip).
2. In your WordPress Admin, open **Plugins -> Add New -> Upload Plugin**.
3. Upload `eosite-shelfgrid-affiliate.zip`, click **Install Now**, and activate.

For full documentation, FAQs, WP-CLI commands, and External Services disclosures, see [`readme.txt`](./readme.txt).

## License

Licensed under the [GNU General Public License v2 or later](https://www.gnu.org/licenses/gpl-2.0.html).
