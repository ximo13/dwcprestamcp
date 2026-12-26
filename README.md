# DWC PrestaShop MCP (`dwcprestamcp`)

[![CI](https://github.com/ximo13/dwcprestamcp/actions/workflows/ci.yml/badge.svg)](https://github.com/ximo13/dwcprestamcp/actions/workflows/ci.yml)

A **standalone MCP (Model Context Protocol) server for PrestaShop**, community-made
and open source. This module embeds its **own** MCP server — powered by the
open-source [`mcp/sdk`](https://github.com/modelcontextprotocol/php-sdk)
(Apache-2.0) — and exposes your store to AI agents (Claude, ChatGPT, Gemini, MCP
Inspector) over its own authenticated HTTP endpoint.

> ⚠️ Independent community project, **not affiliated with PrestaShop SA**. It does
> **not** require and does **not** depend on the official `ps_mcp_server` module.

## Why standalone?

- **No dependency** on `ps_mcp_server` (or `ps_accounts` / `ps_eventbus`).
- Runs **inside PrestaShop**, so tools have direct access to store data
  (`Product`, `Order`, `Db`, …) — no external process, no Webservice API needed.
- One module install, one endpoint, one token.
- 100% open source: your code is MIT, the bundled SDK is Apache-2.0.

## Requirements

- PrestaShop **8.2+** or **9.x**
- PHP **8.1+**
- Composer (to install the bundled dependencies)

## Install

```bash
git clone https://github.com/ximo13/dwcprestamcp.git modules/dwcprestamcp
cd modules/dwcprestamcp
composer install --no-dev   # installs the MCP SDK into vendor/
```

Then install the module in PrestaShop (**Modules > Module Manager**, or the CLI),
open its configuration page, and copy the **endpoint URL** and **token**.

> For a merchant-friendly ZIP (no Composer needed), build a release that bundles
> `vendor/` — see [CONTRIBUTING.md](CONTRIBUTING.md).

## Connect an AI client

### Remote (HTTP) — Claude, ChatGPT, etc.

The config page shows a ready-to-paste snippet, e.g.:

```json
{
  "mcpServers": {
    "prestashop-dwc": {
      "url": "https://your-shop.tld/modules/dwcprestamcp/mcp.php",
      "headers": { "Authorization": "Bearer YOUR_TOKEN" }
    }
  }
}
```

The exact endpoint URL is shown on the module's configuration page.

### Remote with OAuth — Claude.ai, ChatGPT and other connector UIs

Clients that only offer OAuth (or "no authentication") can connect with the
module's built-in OAuth 2.1 server: add a connector with the endpoint URL and
choose **OAuth**. The client discovers the server from the `401` response
(`WWW-Authenticate: Bearer resource_metadata=…`), registers itself (Client ID
Metadata Documents, preferred by ChatGPT, or dynamic client registration) and opens a consent page on your store, where you paste
the module's access token to approve it. Authorization code + PKCE S256,
1-hour access tokens and rotating 90-day refresh tokens; connected apps can be
revoked from the config page.

Discovery documents are served under the module
(`/modules/dwcprestamcp/.well-known/…`) and, when the shop is installed at the
domain root on Apache, also at `/.well-known/…` through a few rules the module
adds above PrestaShop's block in the root `.htaccess`.

As a fallback for clients that cannot send headers, the config page can also
enable the token as a URL parameter (`mcp.php?key=…`, disabled by default).

### Local (STDIO) — Claude Desktop on the same machine

```json
{
  "mcpServers": {
    "prestashop-dwc-local": {
      "command": "php",
      "args": ["/absolute/path/modules/dwcprestamcp/bin/mcp-stdio.php"]
    }
  }
}
```

## Included tools

By default (least privilege), only the **17 base catalog read-only tools** are
exposed. Private queries and write tools are hidden and blocked until you enable
their switch in **Back Office → Module Manager → DWC PrestaShop MCP →
Permissions & Privacy**.

| Tool name                    | Type      | Switch required | Description                                                        |
|------------------------------|-----------|-----------------|-------------------------------------------------------------------|
| `dwc_get_store_info`          | read-only | *(always on)*   | Basic store info: name, default language, active languages and currency (`prestashop_version` and `php_version` require `System, modules & internal reports`). |
| `dwc_get_low_stock_products`  | read-only | *(always on)*   | Products at or below a stock threshold (params: `threshold`, `limit`). |
| `dwc_search_products`         | read-only | *(always on)*   | Search products by name or reference; price, stock, active status. |
| `dwc_get_product_stock`       | read-only | *(always on)*   | Stock of a product, broken down by combination (size/colour).     |
| `dwc_get_product_details`     | read-only | *(always on)*   | Full product sheet: categories, brand, prices excl./incl. tax, EAN, images, combinations, features, tags (`wholesale_price` and `supplier` require `Orders, revenue & wholesale costs`). |
| `dwc_get_low_stock_combinations` | read-only | *(always on)* | Combinations (size/colour) of active products at or below a stock threshold. |
| `dwc_get_unsold_products`     | read-only | *(always on)*   | Active products with stock and no sales in the last N days (dead stock). |
| `dwc_get_unavailable_products` | read-only | *(always on)*  | Disabled products, or active products with stock 0 (and whether back-orders are allowed). |
| `dwc_get_products_with_catalog_issues` | read-only | *(always on)* | Catalog audit: products without image, without a real category, or without EAN. |
| `dwc_get_product_discounts`   | read-only | *(always on)*   | Product discounts (specific prices): reduction, dates, restrictions; active, upcoming or all. |
| `dwc_list_categories`         | read-only | *(always on)*   | Categories (optionally filtered by name) with parent and product count. |
| `dwc_list_brands`             | read-only | *(always on)*   | Brands (manufacturers) with product count. |
| `dwc_filter_products`         | read-only | *(always on)*   | Products by text, category, brand, active status, price range and stock, with sorting and paging. |
| `dwc_list_attributes`         | read-only | *(always on)*   | Combination attribute groups (size, colour…) with their values and ids. |
| `dwc_list_features`           | read-only | *(always on)*   | Features with their predefined values and ids. |
| `dwc_get_products_missing_content` | read-only | *(always on)* | Products whose short/long description or meta is empty or too short (content/SEO audit). |
| `dwc_get_product_content`     | read-only | *(always on)*   | A product's descriptions and SEO meta (with lengths) for review/improvement. |
| `dwc_get_customers`           | private   | Customers (GDPR) | Search customers by email or list the most recent.                |
| `dwc_get_abandoned_carts`     | private   | Customers (GDPR) | Carts with products but no order, within the last N days.         |
| `dwc_get_orders_by_status`    | private   | Orders & revenue | Recent orders, optionally filtered by status name or state id.    |
| `dwc_get_sales_by_date_range` | private   | Orders & revenue | Revenue, order count and average order value for a date range.    |
| `dwc_get_top_selling_products`| private   | Orders & revenue | Best-selling products by quantity in a period.                    |
| `dwc_get_seo_report`          | private   | System & reports | DWC SEO report for the connection's shop: catalog health, opportunities, cached Google metrics, daily history and top pages. Requires `dwcseo`. |
| `dwc_get_geoip_security_report` | private | System & reports | Global GeoIP protection settings and current-shop traffic statistics, country rankings, daily series and recent events. Requires `dwcgeoipsecurity` with its reporting API. |
| `dwc_list_modules`            | private   | System & reports | Installed PrestaShop modules for the current shop (name, version, active status). |
| `dwc_get_module_info`         | private   | System & reports | Detailed metadata, PrestaShop compatibility and registered hooks of an installed module. |
| `dwc_get_module_config`       | private   | System & reports | Non-sensitive `ps_configuration` keys of an installed module (secrets are redacted). |
| `dwc_update_product_description` | **write** | Content & SEO | Update a product's short and/or long description (HTML validated & purified), in the default language or another one (`language` ISO code). |
| `dwc_update_product_meta`     | **write** | Content & SEO | Update a product's SEO meta title and/or meta description, in the default language or another one (`language` ISO code). |
| `dwc_update_product_images`   | **write** | Content & SEO | Image alt texts in one language (also fill all missing ones) and the cover image. |
| `dwc_update_product_tags`     | **write** | Content & SEO | Add, remove or replace the tags of a product in one language. |
| `dwc_update_product_categories` | **write** | Content & SEO | Add/remove categories of a product and set its main category. |
| `dwc_set_product_brand`       | **write** | Content & SEO | Set or remove the brand of a product. |
| `dwc_update_product_features` | **write** | Content & SEO | Set (predefined value or custom text) or remove features of a product. |
| `dwc_update_product`          | **write** | Prices, stock & bulk | Update a product: price, cost price, tax rules group, active, name, reference, EAN/UPC/ISBN/MPN, weight and dimensions, visibility, orderable, show price, minimal quantity, condition, out-of-stock behaviour, friendly URL, availability labels, on-sale, stock. |
| `dwc_update_combination`      | **write** | Prices, stock & bulk | Edit a combination: price impact, reference, EAN-13, weight impact, default combination. |
| `dwc_create_combination`      | **write** | Prices, stock & bulk | Create a combination from one attribute per group, with price impact, reference, EAN, weight and initial stock. |
| `dwc_update_combination_stock` | **write** | Prices, stock & bulk | Set the stock of one combination (size/colour); the product total is recalculated. |
| `dwc_bulk_set_products_active` | **write** | Prices, stock & bulk | Activate/deactivate many products (ids and/or category, brand, only out of stock). Preview first; applies only with `confirm=true`. |
| `dwc_bulk_update_prices`      | **write** | Prices, stock & bulk | Raise/lower prices of a category and/or brand by % or amount. Preview first; applies only with `confirm=true`. |
| `dwc_create_product_discount` | **write** | Prices, stock & bulk | Create a discount (percentage or amount), optionally between two dates, scoped to the current shop. |
| `dwc_update_product_discount` | **write** | Prices, stock & bulk | Change an existing discount: reduction, dates, minimum quantity (not those from catalog price rules). |
| `dwc_delete_product_discount` | **write** | Prices, stock & bulk | Delete a discount (not those from catalog price rules). |
| `dwc_update_module_config`    | **write** | Module settings | Update existing `ps_configuration` keys belonging strictly to the target module (never installs, uninstalls, enables, disables or resets). Preview first; applies only with `confirm=true`. |

### DWC SEO reports

`dwc_get_seo_report` has no parameters and uses only the current connection's
shop. It requires `dwcseo` enabled in that shop, a version providing
`DwcseoAiExport`, and the **System, modules & internal reports** permission
switch enabled (`DWCPRESTAMCP_PRIV_SYSTEM`). It reuses that module's offline
Markdown report, limited to 50 opportunities, 50 pages and 56 days of history.
Google data retains its original refresh date; this tool does not refresh it.
Without Google data, the report still includes the catalog audit.

No Google credentials are returned and no data is changed. If the shop context
or module is unavailable, the result has `available: false` and a message.
Successful results contain `shop_id`, `format: markdown` and `report`.
Reconnect or refresh the MCP client's tool list after changing switches.

### DWC GeoIP Security reports

`dwc_get_geoip_security_report` accepts `days` (1-90, default 30) for aggregate
statistics and `event_limit` (0-100, default 40; 0 skips events). Dates are UTC.
Recent events are the latest retained records, independent of `days`.
The tool uses the connection's shop, requires `dwcgeoipsecurity` enabled there,
and requires the **System, modules & internal reports** permission switch
enabled (`DWCPRESTAMCP_PRIV_SYSTEM`).

Protection settings apply globally; statistics and events belong to the current
shop. Secrets, license/account details, salts, IPs, exception values,
filesystem/admin paths, request paths and user agents are omitted. It does not
initialize tokens, download databases, run DNS checks, import logs or change
protection/.htaccess.

## Security & Permission Switches

- Access is protected by a **Bearer token** (regenerate it anytime from the
  config page). Keep it secret — anyone with it can call your enabled tools.
- **Least-privilege permission switches (disabled by default):** only the 17
  base catalog read-only tools are exposed out of the box. In the module's
  **Permissions & Privacy** tab you can independently enable:
  - **Private queries (read-only):**
    1. *Customers & personal data (GDPR)* (`dwc_get_customers`, `dwc_get_abandoned_carts`)
    2. *Orders, revenue & wholesale costs* (`dwc_get_orders_by_status`, `dwc_get_sales_by_date_range`, `dwc_get_top_selling_products`, plus `wholesale_price` and `supplier` in `dwc_get_product_details`)
    3. *System, modules & internal reports* (`dwc_list_modules`, `dwc_get_module_info`, `dwc_get_module_config`, `dwc_get_seo_report`, `dwc_get_geoip_security_report`, plus PHP/PrestaShop versions in `dwc_get_store_info`)
  - **Modification tools (live store write access):**
    4. *Catalog content, SEO & taxonomy* (descriptions with HTML sanitization, SEO meta, image alt/cover, tags, brand, categories, features)
    5. *Prices, stock, combinations, discounts & bulk edits* (product fields, stock, combinations, specific prices, and two-step `confirm=true` bulk updates)
    6. *Installed module settings* (`dwc_update_module_config`, restricted strictly to the target module's own non-sensitive keys with two-step preview)
- Disabled tools are completely excluded from `tools/list` and blocked from `tools/call`.
- Endpoints (`mcp.php`, `oauth.php`, front controller, STDIO) automatically refuse requests if the module is disabled in PrestaShop.
- The HTTP endpoint enforces **DNS-rebinding protection** (host allowlist from
  your shop's configured domains) and CORS.
- Always serve it over **HTTPS** in production.

## Architecture

```
AI client ──HTTP(S)+Bearer──▶ modules/dwcprestamcp/mcp.php   (physical endpoint)
                                    │  (own .htaccess: allow only mcp.php & oauth.php)
                                    ▼
                         DWC\PrestaMcp\Http\McpHttpHandler
                                    │  (Module::isEnabled, auth, PSR-7, CORS, DNS-rebinding)
                                    ▼
                         DWC\PrestaMcp\Server\McpServerFactory
                                    │  FilteredDiscoverer + ToolPermissions (6 switches)
                                    ▼
                         Mcp\Server (mcp/sdk, Apache-2.0)
                                    │  exposes only enabled #[McpTool] classes
                                    ▼
                         DWC\PrestaMcp\Tools\* ──▶ PrestaShop data (shop-scoped)
```

## Translations

The module uses PrestaShop 8/9's modern Symfony XLIFF 1.2 translation system
(`isUsingNewTranslationSystem(): true`, domain `Modules.Dwcprestamcp.Admin`).
Spanish (`es-ES`) translations ship in
`translations/es-ES/ModulesDwcprestamcpAdmin.es-ES.xlf`. Clear PrestaShop's
cache after installing or updating to load new translation catalogs.

The same handler is also reachable via the friendly URL
`/module/dwcprestamcp/mcp` (front controller), but the physical `mcp.php` is the
recommended endpoint: it ships its own `.htaccess` that grants access to just
that file (and `oauth.php`). It deliberately contains no rewrite or
ModSecurity directives, which many hosts reject with a 500 for the whole
folder; if a host WAF blocks the endpoint, ask the host to whitelist it. The endpoint stays
protected by the Bearer token (the static token or an OAuth access token).
OAuth endpoints live in `oauth.php` (`oauth.php/authorize`, `/token`,
`/register`…), handled by `DWC\PrestaMcp\OAuth\OAuthServer`.

## Develop your own tools

See [CONTRIBUTING.md](CONTRIBUTING.md). In short: drop a class in `src/Tools/`
with a public method annotated `#[McpTool]`; it is discovered automatically.

## License

MIT — see [LICENSE](LICENSE). Bundled dependency `mcp/sdk` is Apache-2.0.
