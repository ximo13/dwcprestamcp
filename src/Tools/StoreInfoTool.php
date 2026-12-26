<?php
/**
 * DWC PrestaShop MCP - StoreInfoTool.
 *
 * @author  DWC
 * @license MIT
 */

namespace DWC\PrestaMcp\Tools;

use DWC\PrestaMcp\Security\ToolPermissions;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Schema\ToolAnnotations;

/**
 * Read-only tools that expose basic information about the PrestaShop store.
 */
class StoreInfoTool
{
    /**
     * Return general information about the current PrestaShop store:
     * shop name, PrestaShop version, PHP version, default language and
     * default currency ISO code.
     *
     * Use this when an AI agent needs a quick, safe overview of the store
     * environment without touching any customer or order data.
     *
     * @return array<string, string> Key/value pairs describing the store.
     */
    #[McpTool(
        name: 'dwc_get_store_info',
        title: 'Get store info',
        description: 'Returns basic, non-sensitive information about the PrestaShop store (name, versions, default language, active languages and currency).',
        annotations: new ToolAnnotations(
            title: 'Get store info',
            readOnlyHint: true,
            destructiveHint: false,
            idempotentHint: true,
            openWorldHint: false
        )
    )]
    public function getStoreInfo(): array
    {
        $context = \Context::getContext();

        $shopName = (string) \Configuration::get('PS_SHOP_NAME');

        // The store defaults come from its configuration: over STDIO or a bare HTTP request the
        // context has no currency (and may not carry the default language).
        $langIso = (string) \Language::getIsoById((int) \Configuration::get('PS_LANG_DEFAULT'));
        if ($langIso === '' && $context !== null && $context->language !== null) {
            $langIso = (string) $context->language->iso_code;
        }

        $currencyIso = '';
        $currency = new \Currency((int) \Configuration::get('PS_CURRENCY_DEFAULT'));
        if (\Validate::isLoadedObject($currency)) {
            $currencyIso = (string) $currency->iso_code;
        } elseif ($context !== null && $context->currency !== null) {
            $currencyIso = (string) $context->currency->iso_code;
        }

        $info = [
            'shop_name' => $shopName !== '' ? $shopName : 'PrestaShop',
            'default_language' => $langIso,
            'default_currency' => $currencyIso,
            'languages' => implode(', ', array_map(
                static fn (array $l): string => (string) $l['iso_code'],
                \Language::getLanguages(true)
            )),
        ];

        if (ToolPermissions::isGroupEnabled(ToolPermissions::PRIV_SYSTEM)) {
            $info['prestashop_version'] = _PS_VERSION_;
            $info['php_version'] = PHP_VERSION;
        }

        return $info;
    }
}
