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

| Tool name                    | Type      | Description                                                        |
|------------------------------|-----------|-------------------------------------------------------------------|
| `dwc_get_store_info`          | read-only | Basic store info: name, PS/PHP version, language, currency.       |
| `dwc_get_low_stock_products`  | read-only | Products at or below a stock threshold (params: `threshold`, `limit`). |
| `dwc_search_products`         | read-only | Search products by name or reference; price, stock, active status. |
| `dwc_get_product_stock`       | read-only | Stock of a product, broken down by combination (size/colour).     |
| `dwc_get_product_details`     | read-only | Full product sheet: categories, brand, supplier, prices excl./incl. tax, EAN, images, combinations, features, tags. |
| `dwc_get_low_stock_combinations` | read-only | Combinations (size/colour) of active products at or below a stock threshold. |
| `dwc_get_unsold_products`     | read-only | Active products with stock and no sales in the last N days (dead stock). |
| `dwc_get_unavailable_products` | read-only | Disabled products, or active products with stock 0 (and whether back-orders are allowed). |
| `dwc_get_products_with_catalog_issues` | read-only | Catalog audit: products without image, without a real category, or without EAN. |
| `dwc_get_product_discounts`   | read-only | Product discounts (specific prices): reduction, dates, restrictions; active, upcoming or all. |
| `dwc_list_categories`         | read-only | Categories (optionally filtered by name) with parent and product count. |
| `dwc_list_brands`             | read-only | Brands (manufacturers) with product count. |
| `dwc_filter_products`         | read-only | Products by text, category, brand, active status, price range and stock, with sorting and paging. |
| `dwc_list_attributes`         | read-only | Combination attribute groups (size, colour…) with their values and ids. |
| `dwc_list_features`           | read-only | Features with their predefined values and ids. |
| `dwc_get_orders_by_status`    | read-only | Recent orders, optionally filtered by status name or state id.    |
| `dwc_get_sales_by_date_range` | read-only | Revenue, order count and average order value for a date range.    |
| `dwc_get_top_selling_products`| read-only | Best-selling products by quantity in a period.                    |
| `dwc_get_customers`           | read-only | Search customers by email or list the most recent.                |
| `dwc_get_abandoned_carts`     | read-only | Carts with products but no order, within the last N days.         |
| `dwc_get_products_missing_content` | read-only | Products whose short/long description or meta is empty or too short (content/SEO audit). |
| `dwc_get_product_content`     | read-only | A product's descriptions and SEO meta (with lengths) for review/improvement. |
| `dwc_get_seo_report`          | read-only | DWC SEO report for the connection's shop: catalog health, opportunities, cached Google metrics, daily history and top pages. Requires `dwcseo`. |
| `dwc_get_geoip_security_report` | read-only | Global GeoIP protection settings and current-shop traffic statistics, country rankings, daily series and recent events. Requires `dwcgeoipsecurity` with its reporting API. |
| `dwc_list_modules`            | read-only | Installed PrestaShop modules for the current shop (name, version, active status). |
| `dwc_get_module_info`         | read-only | Detailed metadata, PrestaShop compatibility and registered hooks of an installed module. |
| `dwc_get_module_config`       | read-only | Non-sensitive `ps_configuration` keys of an installed module (secrets are redacted). |
| `dwc_update_module_config`    | **write** | Update existing `ps_configuration` keys of an installed module (never installs, uninstalls, enables, disables or resets). Preview first; applies only with `confirm=true`. |
| `dwc_update_product`          | **write** | Update a product: price, cost price, tax rules group, active, name, reference, EAN/UPC/ISBN/MPN, weight and dimensions, visibility, orderable, show price, minimal quantity, condition, out-of-stock behaviour, friendly URL, availability labels, on-sale, stock (only provided fields change; translated fields in one language, `language` ISO code). |
| `dwc_update_combination`      | **write** | Edit a combination: price impact, reference, EAN-13, weight impact, default combination. |
| `dwc_create_combination`      | **write** | Create a combination from one attribute per group, with price impact, reference, EAN, weight and initial stock. |
| `dwc_update_combination_stock` | **write** | Set the stock of one combination (size/colour); the product total is recalculated. |
| `dwc_bulk_set_products_active` | **write** | Activate/deactivate many products (ids and/or category, brand, only out of stock). Preview first; applies only with `confirm=true`. |
| `dwc_bulk_update_prices`      | **write** | Raise/lower prices of a category and/or brand by % or amount. Preview first; applies only with `confirm=true`. |
| `dwc_create_product_discount` | **write** | Create a discount (percentage or amount), optionally between two dates. |
| `dwc_update_product_discount` | **write** | Change an existing discount: reduction, dates, minimum quantity (not those from catalog price rules). |
| `dwc_delete_product_discount` | **write** | Delete a discount (not those from catalog price rules). |
| `dwc_update_product_categories` | **write** | Add/remove categories of a product and set its main category. |
| `dwc_set_product_brand`       | **write** | Set or remove the brand of a product. |
| `dwc_update_product_features` | **write** | Set (predefined value or custom text) or remove features of a product. |
| `dwc_update_product_images`   | **write** | Image alt texts in one language (also fill all missing ones) and the cover image. |
| `dwc_update_product_tags`     | **write** | Add, remove or replace the tags of a product in one language. |
| `dwc_update_product_description` | **write** | Update a product's short and/or long description, in the default language or another one (`language` ISO code). |
| `dwc_update_product_meta`     | **write** | Update a product's SEO meta title and/or meta description, in the default language or another one (`language` ISO code). |

### DWC SEO reports

`dwc_get_seo_report` has no parameters and uses only the current connection's
shop. It requires `dwcseo` enabled in that shop and a version providing
`DwcseoAiExport`. It reuses that module's offline Markdown report, limited to
50 opportunities, 50 pages and 56 days of history. Google data retains its
original refresh date; this tool does not refresh it. Without Google data,
the report still includes the catalog audit.

Access follows the existing MCP authentication: any authenticated MCP client
can read this report, just like the other reporting tools. There is no separate
SEO scope or back-office employee permission. STDIO relies on local process
access. No Google credentials are returned and no data is changed.

If the shop context or module is unavailable, the result has `available: false`
and a message. Successful results contain `shop_id`, `format: markdown` and
`report`. Reconnect or refresh the MCP client's tool list after deploying.

### DWC GeoIP Security reports

`dwc_get_geoip_security_report` accepts `days` (1-90, default 30) for aggregate
statistics and `event_limit` (0-100, default 40; 0 skips events). Dates are UTC.
Recent events are the latest retained records, independent of `days`.
The tool uses the connection's shop and requires `dwcgeoipsecurity` enabled there.
Deploy the updated GeoIP module too: its `getSecurityReport()` API and
`src/Stats/SecurityReport.php` provide the read-only projection.

Protection settings apply globally; statistics and events belong to the current
shop. The result explicitly identifies this scope. It includes country rules,
monitor/block mode, provider, engine, crawler policy and exception counts.
Secrets, license/account details, salts, IPs, exception values, filesystem/admin
paths, request paths and user agents are omitted. It does not initialize tokens,
download databases, run DNS checks, import logs or change protection/.htaccess.
Missing stored configuration is identified with `configuration_stored: false`.

Access uses the existing MCP authentication, without a separate GeoIP scope or
employee permission. Success returns `available: true`, `shop_id` and `report`;
missing/disabled/incompatible modules or failures return `available: false` and
a message. Reconnect or refresh the MCP client's tools after deploying.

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
                                    │  (own .htaccess: allow only this file)
                                    ▼
                         DWC\PrestaMcp\Http\McpHttpHandler
                                    │  (auth, PSR-7, middleware)
                                    ▼
                         Mcp\Server (mcp/sdk, Apache-2.0)
                                    │  discovers #[McpTool] in src/Tools
                                    ▼
                         DWC\PrestaMcp\Tools\* ──▶ PrestaShop data
```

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
