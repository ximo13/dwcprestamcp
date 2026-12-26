<?php
/**
 * DWC PrestaShop MCP - ToolPermissions.
 *
 * Centralizes permission switches for private read-only queries and live-store
 * modification (write) tools. All restricted groups default to disabled (0)
 * following the principle of least privilege.
 *
 * @author  DWC
 * @license MIT
 */

namespace DWC\PrestaMcp\Security;

class ToolPermissions
{
    /** Private read-only switches (all <= 32 chars for PrestaShop Configuration compatibility). */
    public const PRIV_CUSTOMERS = 'DWCPRESTAMCP_PRIV_CUSTOMERS';

    public const PRIV_SALES = 'DWCPRESTAMCP_PRIV_SALES';

    public const PRIV_SYSTEM = 'DWCPRESTAMCP_PRIV_SYSTEM';

    /** Modification / write switches (all <= 32 chars). */
    public const WRITE_CONTENT = 'DWCPRESTAMCP_WRITE_CONTENT';

    public const WRITE_CATALOG = 'DWCPRESTAMCP_WRITE_CATALOG';

    public const WRITE_MODULES = 'DWCPRESTAMCP_WRITE_MODULES';

    /**
     * All configurable permission keys in display order.
     *
     * @var list<string>
     */
    public const ALL_GROUPS = [
        self::PRIV_CUSTOMERS,
        self::PRIV_SALES,
        self::PRIV_SYSTEM,
        self::WRITE_CONTENT,
        self::WRITE_CATALOG,
        self::WRITE_MODULES,
    ];

    /**
     * Base public/catalog read-only tools that are always available when the
     * module is active.
     *
     * @var list<string>
     */
    public const BASE_READ_TOOLS = [
        'dwc_get_store_info',
        'dwc_search_products',
        'dwc_filter_products',
        'dwc_get_product_stock',
        'dwc_get_low_stock_products',
        'dwc_get_low_stock_combinations',
        'dwc_get_product_details',
        'dwc_get_products_with_catalog_issues',
        'dwc_get_unsold_products',
        'dwc_get_unavailable_products',
        'dwc_get_product_discounts',
        'dwc_list_categories',
        'dwc_list_brands',
        'dwc_list_features',
        'dwc_list_attributes',
        'dwc_get_products_missing_content',
        'dwc_get_product_content',
    ];

    /**
     * Mapping of each restricted tool name to the permission group key that
     * unlocks it.
     *
     * @var array<string, string>
     */
    public const TOOL_GROUPS = [
        // Private queries: Customers & personal data (GDPR / PII)
        'dwc_get_customers' => self::PRIV_CUSTOMERS,
        'dwc_get_abandoned_carts' => self::PRIV_CUSTOMERS,

        // Private queries: Orders, revenue & commercial sales
        'dwc_get_orders_by_status' => self::PRIV_SALES,
        'dwc_get_sales_by_date_range' => self::PRIV_SALES,
        'dwc_get_top_selling_products' => self::PRIV_SALES,

        // Private queries: Installed modules, config & SEO/GeoIP internal reports
        'dwc_list_modules' => self::PRIV_SYSTEM,
        'dwc_get_module_info' => self::PRIV_SYSTEM,
        'dwc_get_module_config' => self::PRIV_SYSTEM,
        'dwc_get_geoip_security_report' => self::PRIV_SYSTEM,
        'dwc_get_seo_report' => self::PRIV_SYSTEM,

        // Write tools: Product content, SEO meta, images, tags, brand, categories & features
        'dwc_update_product_description' => self::WRITE_CONTENT,
        'dwc_update_product_meta' => self::WRITE_CONTENT,
        'dwc_update_product_images' => self::WRITE_CONTENT,
        'dwc_update_product_tags' => self::WRITE_CONTENT,
        'dwc_update_product_categories' => self::WRITE_CONTENT,
        'dwc_set_product_brand' => self::WRITE_CONTENT,
        'dwc_update_product_features' => self::WRITE_CONTENT,

        // Write tools: Prices, stock, combinations, discounts & bulk catalog updates
        'dwc_update_product' => self::WRITE_CATALOG,
        'dwc_create_combination' => self::WRITE_CATALOG,
        'dwc_update_combination' => self::WRITE_CATALOG,
        'dwc_update_combination_stock' => self::WRITE_CATALOG,
        'dwc_create_product_discount' => self::WRITE_CATALOG,
        'dwc_update_product_discount' => self::WRITE_CATALOG,
        'dwc_delete_product_discount' => self::WRITE_CATALOG,
        'dwc_bulk_update_prices' => self::WRITE_CATALOG,
        'dwc_bulk_set_products_active' => self::WRITE_CATALOG,

        // Write tools: Module configuration changes
        'dwc_update_module_config' => self::WRITE_MODULES,
    ];

    /**
     * Initialize missing permission keys to disabled (0) by default.
     */
    public static function installDefaults(): bool
    {
        if (!class_exists('Configuration')) {
            return false;
        }
        $ok = true;
        foreach (self::ALL_GROUPS as $groupKey) {
            $existing = \Configuration::get($groupKey);
            if ($existing === false || $existing === null || $existing === '') {
                $ok = \Configuration::updateValue($groupKey, 0) && $ok;
            }
        }

        return $ok;
    }

    /**
     * Remove all permission configuration keys on module uninstall.
     */
    public static function uninstall(): bool
    {
        if (!class_exists('Configuration') || !method_exists('Configuration', 'deleteByName')) {
            return false;
        }
        $ok = true;
        foreach (self::ALL_GROUPS as $groupKey) {
            $ok = \Configuration::deleteByName($groupKey) && $ok;
        }

        return $ok;
    }

    /**
     * Check whether a specific permission switch is enabled.
     * Defaults to false (least privilege) when unset.
     */
    public static function isGroupEnabled(string $groupKey): bool
    {
        if (!in_array($groupKey, self::ALL_GROUPS, true) || !class_exists('Configuration')) {
            return false;
        }

        return (int) \Configuration::get($groupKey) === 1;
    }

    /**
     * Return the current boolean state of every permission switch.
     *
     * @return array<string, bool>
     */
    public static function allStates(): array
    {
        $states = [];
        foreach (self::ALL_GROUPS as $groupKey) {
            $states[$groupKey] = self::isGroupEnabled($groupKey);
        }

        return $states;
    }

    /**
     * Return the tool names governed by a permission group.
     *
     * @return list<string>
     */
    public static function toolsForGroup(string $groupKey): array
    {
        $tools = [];
        foreach (self::TOOL_GROUPS as $tool => $group) {
            if ($group === $groupKey) {
                $tools[] = $tool;
            }
        }

        return $tools;
    }

    /**
     * Determine whether a discovered MCP tool is allowed to be exposed and called.
     *
     * - Tools in BASE_READ_TOOLS are always allowed.
     * - Tools mapped in TOOL_GROUPS require their corresponding switch enabled.
     * - Unmapped custom tools added under src/Tools/: allowed only if explicitly
     *   annotated with readOnlyHint=true; custom write tools require WRITE_CATALOG
     *   as a fail-safe default so unmapped mutations never bypass write controls.
     */
    public static function isToolAllowed(string $toolName, ?bool $readOnlyHint = null): bool
    {
        if (isset(self::TOOL_GROUPS[$toolName])) {
            return self::isGroupEnabled(self::TOOL_GROUPS[$toolName]);
        }

        if (in_array($toolName, self::BASE_READ_TOOLS, true)) {
            return true;
        }

        if ($readOnlyHint === true) {
            return true;
        }

        return self::isGroupEnabled(self::WRITE_CATALOG);
    }
}
