<?php
/**
 * DWC PrestaShop MCP - ModuleConfigWriteTool.
 *
 * @author  DWC
 * @license MIT
 */

namespace DWC\PrestaMcp\Tools;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

/**
 * Safe write tool to update existing ps_configuration settings of an installed
 * module. Strictly configuration-only: never installs, uninstalls, enables,
 * disables or resets any module.
 */
class ModuleConfigWriteTool
{
    /** Core PrestaShop configuration prefixes/keys that cannot be changed via module config. */
    private const BLOCKED_CORE_KEYS = [
        'PS_SHOP_DOMAIN',
        'PS_SHOP_DOMAIN_SSL',
        'PS_SSL_ENABLED',
        'PS_SSL_ENABLED_EVERYWHERE',
        'PS_SHOP_ENABLE',
        'PS_MAINTENANCE_IP',
        'PS_REWRITING_SETTINGS',
        'PS_MULTISHOP_FEATURE_ACTIVE',
        'PS_HTACCESS_CACHE_CONTROL',
        'PS_MAIL_SERVER',
        'PS_MAIL_USER',
        'PS_MAIL_PASSWD',
        'PS_MAIL_METHOD',
        'PS_MAIL_SMTP_PORT',
        'PS_MAIL_SMTP_ENCRYPTION',
        'PS_CIPHER_ALGORITHM',
        'PS_COOKIE_CHECKIP',
        'PS_COOKIE_LIFETIME_BO',
        'PS_COOKIE_LIFETIME_FO',
    ];

    /**
     * Update existing configuration keys (ps_configuration) of an installed
     * module for the current shop.
     *
     * Two-step by design: without confirm=true it only validates the keys and
     * returns a PREVIEW (old vs new values) without changing anything. Show the
     * preview to the merchant and call again with confirm=true after approval.
     *
     * Never installs, uninstalls, enables, disables or resets modules. Refuses
     * sensitive keys (passwords, tokens, secrets, API keys), core shop settings
     * and dwcprestamcp's own configuration.
     *
     * @param string               $module_name Technical name of the installed module.
     * @param array<int, mixed>    $settings    Items {"key": "KEY_NAME", "value": "new_value"} (1-30).
     * @param bool                 $confirm     false = preview only; true = apply. Defaults to false.
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'dwc_update_module_config',
        title: 'Update module configuration',
        description: 'Updates existing configuration keys (ps_configuration) of an installed module for the current shop. Only configuration values change: never installs, uninstalls, enables, disables or resets modules. Refuses sensitive keys (passwords, tokens, API keys, secrets), core shop keys and dwcprestamcp itself. Without confirm=true it only returns a preview (old vs new values) and changes nothing: show it to the merchant and only call again with confirm=true after explicit approval. Modifies live store data.',
        annotations: new ToolAnnotations(title: 'Update module configuration', readOnlyHint: false, destructiveHint: true, idempotentHint: true, openWorldHint: false)
    )]
    public function updateModuleConfig(
        #[Schema(type: 'string', minLength: 1, maxLength: 64, pattern: '^[a-zA-Z0-9_-]+$')]
        string $module_name,
        #[Schema(
            type: 'array',
            items: [
                'type' => 'object',
                'properties' => [
                    'key' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 254, 'pattern' => '^[A-Za-z0-9_]+$'],
                    'value' => ['type' => 'string', 'maxLength' => 65535],
                ],
                'required' => ['key', 'value'],
            ],
            minItems: 1,
            maxItems: 30
        )]
        array $settings,
        bool $confirm = false
    ): array {
        $name = trim($module_name);
        if (!ModuleTools::isValidModuleName($name)) {
            return ['success' => false, 'message' => 'Invalid module name.'];
        }
        if (ModuleTools::isBlockedModule($name)) {
            return ['success' => false, 'message' => sprintf('Modifying configuration for protected/payment module "%s" via MCP is not allowed.', $name)];
        }
        if ($settings === [] || count($settings) > 30) {
            return ['success' => false, 'message' => 'Provide between 1 and 30 settings to update.'];
        }

        [, $idShop] = ProductQueryTools::ctx();
        $db = \Db::getInstance();

        $installed = (int) $db->getValue('SELECT id_module FROM `' . _DB_PREFIX_ . 'module` WHERE name = \'' . pSQL($name) . '\'');
        if ($installed <= 0) {
            return ['success' => false, 'message' => sprintf('Module "%s" is not installed.', $name)];
        }

        // Validate every requested key before applying any change.
        $validated = [];
        foreach ($settings as $index => $item) {
            $item = is_array($item) ? $item : [];
            $key = isset($item['key']) && is_string($item['key']) ? trim($item['key']) : '';
            if ($key === '' || !preg_match('/^[A-Za-z0-9_]{2,254}$/', $key)) {
                return ['success' => false, 'message' => sprintf('Item %d: invalid configuration key.', $index)];
            }
            if (!isset($item['value']) || !is_scalar($item['value'])) {
                return ['success' => false, 'message' => sprintf('Item %d: value must be a string or scalar.', $index)];
            }
            $newValue = (string) $item['value'];

            if (ModuleTools::isSensitiveKey($key)) {
                return ['success' => false, 'message' => sprintf('Configuration key "%s" is protected (sensitive) and cannot be modified.', $key)];
            }
            if (in_array(strtoupper($key), self::BLOCKED_CORE_KEYS, true)) {
                return ['success' => false, 'message' => sprintf('Configuration key "%s" is a protected core setting and cannot be modified.', $key)];
            }
            if (!ModuleTools::keyBelongsToModule($key, $name)) {
                return ['success' => false, 'message' => sprintf('Configuration key "%s" does not match module "%s" namespace prefix (%s).', $key, $name, implode(' / ', ModuleTools::allowedPrefixesForModule($name)))];
            }

            // Key must already exist in ps_configuration (prevents inventing arbitrary keys).
            $existing = $db->getRow(
                'SELECT value FROM `' . _DB_PREFIX_ . 'configuration`
                 WHERE name = \'' . pSQL($key) . '\' AND (id_shop = ' . $idShop . ' OR id_shop IS NULL)
                 ORDER BY (id_shop IS NULL) ASC
                 LIMIT 1'
            );
            if (!is_array($existing) || $existing === []) {
                return ['success' => false, 'message' => sprintf('Configuration key "%s" does not exist. Inspect existing keys with dwc_get_module_config first.', $key)];
            }

            $validated[$key] = [
                'key' => $key,
                'old_value' => (string) ($existing['value'] ?? ''),
                'new_value' => $newValue,
            ];
        }

        $changes = array_values($validated);
        if (!$confirm) {
            return [
                'success' => true,
                'applied' => false,
                'preview' => true,
                'shop_id' => $idShop,
                'module' => $name,
                'changes' => $changes,
                'message' => 'Preview only, nothing changed. Show this to the merchant and call again with confirm=true to apply.',
            ];
        }

        $updated = [];
        $failed = [];
        foreach ($changes as $c) {
            $ok = \Configuration::updateValue($c['key'], $c['new_value'], false, null, $idShop);
            if ($ok) {
                $updated[] = $c['key'];
            } else {
                $failed[] = $c['key'];
            }
        }

        if ($updated !== [] && class_exists('PrestaShopLogger')) {
            \PrestaShopLogger::addLog(
                sprintf('[dwcprestamcp] Updated config for module "%s" (shop %d): %s', $name, $idShop, implode(', ', $updated)),
                1
            );
        }

        return [
            'success' => $failed === [],
            'applied' => true,
            'shop_id' => $idShop,
            'module' => $name,
            'updated_keys' => $updated,
            'failed_keys' => $failed,
            'changes' => $changes,
            'message' => $failed === []
                ? sprintf('Updated %d configuration setting(s) for module "%s".', count($updated), $name)
                : sprintf('Updated %d setting(s), %d failed for module "%s".', count($updated), count($failed), $name),
        ];
    }
}
