<?php
/**
 * DWC PrestaShop MCP - ModuleTools.
 *
 * @author  DWC
 * @license MIT
 */

namespace DWC\PrestaMcp\Tools;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

/**
 * Read-only tools to inspect installed PrestaShop modules, their hooks,
 * diagnostics and non-sensitive configuration keys. Never performs lifecycle
 * actions (install, uninstall, enable, disable, reset).
 */
class ModuleTools
{
    /** Substrings identifying sensitive configuration keys that must never be read or modified. */
    private const SENSITIVE_PATTERNS = [
        'PASS',
        'PWD',
        'SECRET',
        'TOKEN',
        'API_KEY',
        'APIKEY',
        'PRIVATE_KEY',
        'PUBLIC_KEY',
        'AUTH_KEY',
        'COOKIE_KEY',
        'RIJNDAEL',
        'CREDENTIAL',
        'CERT',
        'SALT',
        'SIGNATURE',
        'OAUTH',
        'LICENSE',
        'LICENCE',
        'WEBHOOK',
        'CLIENT_SECRET',
        'DWCPRESTAMCP',
        'REDSYS',
        'SERVIRED',
        'CECA',
        'TPV',
        'FUC',
        'PAYPAL',
        'STRIPE',
        'BIZUM',
        'MERCHANT',
        'IBAN',
        'SWIFT',
        'BIC',
        'PS_CHECKOUT',
        'KLARNA',
        'ADYEN',
        'MOLLIE',
        'BRAINTREE',
        'SEQURA',
        'MERCADOPAGO',
        'BANKWIRE',
        'WIREPAYMENT',
        'SMTP',
        'CIPHER',
        'ENCRYPT',
        'CRYPT',
    ];

    /** Module name substrings blocked completely from config read/write (payment gateways & MCP itself). */
    private const BLOCKED_MODULE_PATTERNS = [
        'dwcprestamcp',
        'redsys',
        'servired',
        'ceca',
        'tpv',
        'paypal',
        'stripe',
        'bizum',
        'ps_checkout',
        'klarna',
        'adyen',
        'mollie',
        'braintree',
        'sequra',
        'mercadopago',
        'wirepayment',
        'bankwire',
    ];

    /**
     * List installed modules for the current shop, optionally filtered by
     * technical name or active status.
     *
     * @param string|null $search Text to match in the module technical name. Null = all.
     * @param bool|null   $active true = active only, false = inactive only, null = both.
     * @param int         $limit  Max modules to return (1-300). Defaults to 100.
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'dwc_list_modules',
        title: 'List installed modules',
        description: 'Lists installed PrestaShop modules for the current shop with id, technical name, version and active status. Optionally filter by name substring or active status. Read-only; does not install, uninstall, enable, disable or reset modules.',
        annotations: new ToolAnnotations(title: 'List installed modules', readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false)
    )]
    public function listModules(
        #[Schema(type: 'string', maxLength: 128)]
        ?string $search = null,
        ?bool $active = null,
        #[Schema(type: 'integer', minimum: 1, maximum: 300)]
        int $limit = 100
    ): array {
        $limit = min(300, max(1, $limit));
        [, $idShop] = ProductQueryTools::ctx();
        $db = \Db::getInstance();

        $where = ['1'];
        if ($search !== null && trim($search) !== '') {
            $where[] = 'm.name LIKE \'%' . pSQL(trim($search), true) . '%\'';
        }
        if ($active === true) {
            $where[] = 'm.active = 1 AND ms.id_module IS NOT NULL';
        } elseif ($active === false) {
            $where[] = '(m.active = 0 OR ms.id_module IS NULL)';
        }

        $from = ' FROM `' . _DB_PREFIX_ . 'module` m
                 LEFT JOIN `' . _DB_PREFIX_ . 'module_shop` ms
                    ON ms.id_module = m.id_module AND ms.id_shop = ' . $idShop . '
                 WHERE ' . implode(' AND ', $where);

        $total = (int) $db->getValue('SELECT COUNT(*)' . $from);
        $rows = $db->executeS(
            'SELECT m.id_module, m.name, m.version, m.active, (ms.id_module IS NOT NULL) AS shop_active'
            . $from . '
             ORDER BY m.name ASC
             LIMIT ' . $limit
        );

        $modules = [];
        foreach (is_array($rows) ? $rows : [] as $r) {
            $modules[] = [
                'id_module' => (int) $r['id_module'],
                'name' => (string) $r['name'],
                'version' => (string) $r['version'],
                'active' => (bool) $r['active'] && (bool) $r['shop_active'],
            ];
        }

        return [
            'shop_id' => $idShop,
            'total' => $total,
            'returned' => count($modules),
            'modules' => $modules,
        ];
    }

    /**
     * Get detailed metadata, compatibility and registered hooks of one
     * installed module.
     *
     * @param string $module_name Technical name of the module (e.g. "ps_emailsubscription").
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'dwc_get_module_info',
        title: 'Get module info and hooks',
        description: 'Returns details of one installed module: display name, description, version, author, tab, active status, PrestaShop version compatibility, whether it is configurable, and its registered hooks in the current shop. Read-only.',
        annotations: new ToolAnnotations(title: 'Get module info and hooks', readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false)
    )]
    public function getModuleInfo(
        #[Schema(type: 'string', minLength: 1, maxLength: 64, pattern: '^[a-zA-Z0-9_-]+$')]
        string $module_name
    ): array {
        $name = trim($module_name);
        if (!self::isValidModuleName($name)) {
            return ['found' => false, 'message' => 'Invalid module name.'];
        }

        [, $idShop] = ProductQueryTools::ctx();
        $db = \Db::getInstance();

        $row = $db->getRow(
            'SELECT m.id_module, m.name, m.version, m.active, (ms.id_module IS NOT NULL) AS shop_active
             FROM `' . _DB_PREFIX_ . 'module` m
             LEFT JOIN `' . _DB_PREFIX_ . 'module_shop` ms
                ON ms.id_module = m.id_module AND ms.id_shop = ' . $idShop . '
             WHERE m.name = \'' . pSQL($name) . '\''
        );
        if (!is_array($row) || $row === []) {
            return ['found' => false, 'name' => $name, 'message' => sprintf('Module "%s" is not installed.', $name)];
        }

        $idModule = (int) $row['id_module'];
        $hookRows = $db->executeS(
            'SELECT h.name, hm.position
             FROM `' . _DB_PREFIX_ . 'hook_module` hm
             INNER JOIN `' . _DB_PREFIX_ . 'hook` h ON h.id_hook = hm.id_hook
             WHERE hm.id_module = ' . $idModule . ' AND hm.id_shop = ' . $idShop . '
             ORDER BY h.name ASC'
        );
        $hooks = [];
        foreach (is_array($hookRows) ? $hookRows : [] as $h) {
            $hooks[] = [
                'name' => (string) $h['name'],
                'position' => (int) $h['position'],
            ];
        }

        $meta = [
            'display_name' => $name,
            'description' => '',
            'author' => '',
            'tab' => '',
            'is_configurable' => false,
            'ps_versions_compliancy' => null,
        ];
        try {
            $instance = \Module::getInstanceByName($name);
            if ($instance instanceof \Module) {
                $meta['display_name'] = (string) ($instance->displayName ?? $name);
                $meta['description'] = (string) ($instance->description ?? '');
                $meta['author'] = (string) ($instance->author ?? '');
                $meta['tab'] = (string) ($instance->tab ?? '');
                $meta['is_configurable'] = method_exists($instance, 'getContent');
                $meta['ps_versions_compliancy'] = is_array($instance->ps_versions_compliancy ?? null) ? $instance->ps_versions_compliancy : null;
            }
        } catch (\Throwable $e) {
            // Keep DB-level info if instantiating a third-party module fails.
        }

        return [
            'found' => true,
            'shop_id' => $idShop,
            'id_module' => $idModule,
            'name' => $name,
            'version' => (string) $row['version'],
            'active' => (bool) $row['active'] && (bool) $row['shop_active'],
            'display_name' => $meta['display_name'],
            'description' => $meta['description'],
            'author' => $meta['author'],
            'tab' => $meta['tab'],
            'is_configurable' => $meta['is_configurable'],
            'ps_versions_compliancy' => $meta['ps_versions_compliancy'],
            'hooks' => $hooks,
        ];
    }

    /**
     * Read non-sensitive configuration settings stored in ps_configuration for
     * an installed module. Sensitive keys (passwords, tokens, API keys,
     * secrets) are always redacted.
     *
     * @param string      $module_name Technical name of the installed module.
     * @param string|null $prefix      Optional configuration key prefix (e.g. "BLOCKREASSURANCE_"). Null = auto-detect from module name.
     * @param int         $limit       Max keys to return (1-200). Defaults to 100.
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'dwc_get_module_config',
        title: 'Get module configuration',
        description: 'Reads configuration keys stored in ps_configuration for an installed module (for the current shop or global fallback). Automatically redacts sensitive keys (passwords, tokens, secrets, API keys) and refuses reading dwcprestamcp itself. Use before dwc_update_module_config.',
        annotations: new ToolAnnotations(title: 'Get module configuration', readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false)
    )]
    public function getModuleConfig(
        #[Schema(type: 'string', minLength: 1, maxLength: 64, pattern: '^[a-zA-Z0-9_-]+$')]
        string $module_name,
        #[Schema(type: 'string', minLength: 2, maxLength: 64, pattern: '^[A-Za-z0-9_]+$')]
        ?string $prefix = null,
        #[Schema(type: 'integer', minimum: 1, maximum: 200)]
        int $limit = 100
    ): array {
        $name = trim($module_name);
        if (!self::isValidModuleName($name)) {
            return ['found' => false, 'message' => 'Invalid module name.'];
        }
        if (self::isBlockedModule($name)) {
            return ['found' => false, 'message' => sprintf('Reading configuration for protected/payment module "%s" is not allowed.', $name)];
        }

        [, $idShop] = ProductQueryTools::ctx();
        $db = \Db::getInstance();

        $installed = (int) $db->getValue('SELECT id_module FROM `' . _DB_PREFIX_ . 'module` WHERE name = \'' . pSQL($name) . '\'');
        if ($installed <= 0) {
            return ['found' => false, 'name' => $name, 'message' => sprintf('Module "%s" is not installed.', $name)];
        }

        $prefixes = [];
        if ($prefix !== null && trim($prefix) !== '') {
            $cleanPrefix = strtoupper(trim($prefix));
            if (!preg_match('/^[A-Z0-9_]{3,64}$/', $cleanPrefix)) {
                return ['found' => false, 'message' => 'Invalid prefix format (use 3-64 uppercase alphanumeric/underscore characters).'];
            }
            if (!self::isAllowedReadPrefixForModule($cleanPrefix, $name)) {
                return ['found' => false, 'message' => sprintf('Prefix "%s" is not allowed for module "%s" (core PrestaShop and protected/payment prefixes cannot be queried).', $cleanPrefix, $name)];
            }
            $prefixes[] = $cleanPrefix;
        } else {
            $prefixes = self::allowedPrefixesForModule($name);
        }

        $likeParts = [];
        foreach (array_unique($prefixes) as $p) {
            $likeParts[] = 'c.name LIKE \'' . pSQL($p, true) . '%\'';
        }

        $limit = min(200, max(1, $limit));
        $rows = $db->executeS(
            'SELECT c.name, c.value, c.id_shop, c.date_upd
             FROM `' . _DB_PREFIX_ . 'configuration` c
             WHERE (' . implode(' OR ', $likeParts) . ')
               AND (c.id_shop = ' . $idShop . ' OR c.id_shop IS NULL)
             ORDER BY c.name ASC, (c.id_shop IS NULL) ASC
             LIMIT ' . ($limit * 2)
        );

        $seen = [];
        $settings = [];
        foreach (is_array($rows) ? $rows : [] as $r) {
            $key = (string) $r['name'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $redacted = self::isSensitiveKey($key);
            $settings[] = [
                'key' => $key,
                'value' => $redacted ? '[REDACTED]' : (string) ($r['value'] ?? ''),
                'redacted' => $redacted,
                'scope' => $r['id_shop'] === null ? 'global' : 'shop',
                'date_upd' => (string) ($r['date_upd'] ?? ''),
            ];
            if (count($settings) >= $limit) {
                break;
            }
        }

        return [
            'found' => true,
            'shop_id' => $idShop,
            'module' => $name,
            'prefixes_searched' => array_values(array_unique($prefixes)),
            'count' => count($settings),
            'settings' => $settings,
        ];
    }

    /**
     * Canonical ps_configuration key prefixes belonging to a module name.
     *
     * @return list<string>
     */
    public static function allowedPrefixesForModule(string $moduleName): array
    {
        $upper = strtoupper(str_replace('-', '_', trim($moduleName)));
        $prefixes = [$upper . '_'];
        $compact = str_replace('_', '', $upper);
        if ($compact !== $upper && strlen($compact) >= 3) {
            $prefixes[] = $compact . '_';
        }

        return $prefixes;
    }

    /**
     * Whether a ps_configuration key strictly belongs to the target module's
     * own namespace (enforced on write operations so one module cannot be used
     * as a pretext to overwrite core PrestaShop or another module's keys).
     */
    public static function keyBelongsToModule(string $key, string $moduleName): bool
    {
        $upperKey = strtoupper(trim($key));
        foreach (self::allowedPrefixesForModule($moduleName) as $prefix) {
            if (strncmp($upperKey, $prefix, strlen($prefix)) === 0 && strlen($upperKey) > strlen($prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Validate a custom prefix supplied to dwc_get_module_config: blocks
     * PrestaShop core PS_* dumps (unless matching a ps_<module> namespace) and
     * sensitive/payment module prefixes.
     */
    public static function isAllowedReadPrefixForModule(string $cleanPrefix, string $moduleName): bool
    {
        if (self::isSensitiveKey($cleanPrefix)) {
            return false;
        }
        $lowerPrefix = strtolower(rtrim($cleanPrefix, '_'));
        foreach (self::BLOCKED_MODULE_PATTERNS as $blocked) {
            if (strpos($lowerPrefix, $blocked) !== false || strpos(str_replace('_', '', $lowerPrefix), str_replace('_', '', $blocked)) !== false) {
                return false;
            }
        }
        if ($cleanPrefix === 'PS' || strncmp($cleanPrefix, 'PS_', 3) === 0) {
            $expectedPsPrefix = strtoupper(str_replace('-', '_', trim($moduleName))) . '_';

            return strncmp($expectedPsPrefix, 'PS_', 3) === 0
                && strncmp($cleanPrefix, $expectedPsPrefix, strlen($expectedPsPrefix)) === 0;
        }

        return true;
    }

    public static function isValidModuleName(string $name): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $name);
    }

    public static function isBlockedModule(string $name): bool
    {
        $lower = strtolower($name);
        foreach (self::BLOCKED_MODULE_PATTERNS as $pattern) {
            if (strpos($lower, $pattern) !== false) {
                return true;
            }
        }
        try {
            $instance = \Module::getInstanceByName($name);
            if ($instance instanceof \Module && strtolower((string) ($instance->tab ?? '')) === 'payments_gateways') {
                return true;
            }
        } catch (\Throwable $e) {
            // Fall back to pattern matching if module instantiation fails.
        }

        return false;
    }

    public static function isSensitiveKey(string $key): bool
    {
        $upper = strtoupper($key);
        foreach (self::SENSITIVE_PATTERNS as $pattern) {
            if (strpos($upper, $pattern) !== false) {
                return true;
            }
        }

        return false;
    }
}
