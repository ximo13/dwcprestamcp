<?php
/** Standalone checks for the 6 permission switches, FilteredDiscoverer, XSS protection and field-level privacy. */
require dirname(__DIR__) . '/vendor/autoload.php';

use DWC\PrestaMcp\Security\ToolPermissions;
use DWC\PrestaMcp\Server\FilteredDiscoverer;
use DWC\PrestaMcp\Tools\DescriptionWriteTool;
use DWC\PrestaMcp\Tools\StoreInfoTool;

if (!defined('_PS_VERSION_')) {
    define('_PS_VERSION_', '8.2.1');
}
if (!defined('_DB_PREFIX_')) {
    define('_DB_PREFIX_', 'ps_');
}

class Configuration
{
    /** @var array<string, mixed> */
    public static array $store = [
        'PS_SHOP_NAME' => 'Test Shop',
        'PS_LANG_DEFAULT' => 1,
        'PS_CURRENCY_DEFAULT' => 1,
        'PS_ALLOW_HTML_IFRAME' => 0,
        'PS_USE_HTMLPURIFIER' => 1,
    ];

    public static function get(string $key): mixed
    {
        return self::$store[$key] ?? false;
    }

    public static function updateValue(string $key, mixed $value): bool
    {
        self::$store[$key] = $value;

        return true;
    }

    public static function deleteByName(string $key): bool
    {
        unset(self::$store[$key]);

        return true;
    }
}

class Language
{
    public int $id = 1;
    public string $iso_code = 'es';

    public static function getIsoById(int $id): string
    {
        return $id === 1 ? 'es' : '';
    }

    public static function getIdByIso(string $iso, bool $noCache = false): int
    {
        return $iso === 'es' ? 1 : 0;
    }

    /** @return array<int, array<string, mixed>> */
    public static function getLanguages(bool $active = true): array
    {
        return [['id_lang' => 1, 'iso_code' => 'es']];
    }
}

class Currency
{
    public string $iso_code = 'EUR';
    public bool $loaded = true;

    public function __construct(int $id = 0)
    {
    }
}

class Context
{
    public ?Language $language = null;
    public ?Currency $currency = null;
    public ?object $shop = null;

    public static function getContext(): self
    {
        $c = new self();
        $c->language = new Language();
        $c->currency = new Currency(1);
        $c->shop = (object) ['id' => 1];

        return $c;
    }
}

class Validate
{
    public static function isLoadedObject(mixed $obj): bool
    {
        return is_object($obj) && ($obj->loaded ?? true);
    }

    public static function isGenericName(string $s): bool
    {
        return !preg_match('/[<>={}]/', $s);
    }

    public static function isCleanHtml(string $html, bool $allowIframe = false): bool
    {
        if (preg_match('/<script\b|onerror\s*=|onload\s*=|javascript:/i', $html)) {
            return false;
        }
        if (!$allowIframe && preg_match('/<iframe\b/i', $html)) {
            return false;
        }

        return true;
    }
}

class Tools
{
    public static function purifyHTML(string $html): string
    {
        return str_replace('<b>', '<strong>', str_replace('</b>', '</strong>', $html));
    }
}

class Product
{
    public bool $loaded = true;
    /** @var array<int, string> */
    public array $description = [];
    /** @var array<int, string> */
    public array $description_short = [];
    /** @var array<int, string> */
    public array $meta_title = [];
    /** @var array<int, string> */
    public array $meta_description = [];
    public static ?self $lastSaved = null;

    public function __construct(?int $id = null, bool $full = false, ?int $idLang = null, ?int $idShop = null)
    {
    }

    public function save(): bool
    {
        self::$lastSaved = $this;

        return true;
    }
}

function check(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

$moduleRoot = dirname(__DIR__);

// 1. Every configuration key must be <= 32 characters
foreach (ToolPermissions::ALL_GROUPS as $groupKey) {
    check(strlen($groupKey) <= 32, "Config key {$groupKey} exceeds 32 characters");
}

// 2. Default state: all 6 switches disabled (least privilege) -> only 17 base read-only tools discovered
ToolPermissions::installDefaults();
foreach (ToolPermissions::ALL_GROUPS as $groupKey) {
    check(ToolPermissions::isGroupEnabled($groupKey) === false, "{$groupKey} must default to disabled");
}

$discoverer = new FilteredDiscoverer();
$defaultTools = $discoverer->discover($moduleRoot, ['src/Tools'])->getTools();
check(count($defaultTools) === count(ToolPermissions::BASE_READ_TOOLS), 'Only base read-only tools may be exposed by default, got ' . count($defaultTools));
foreach (array_keys(ToolPermissions::TOOL_GROUPS) as $restrictedTool) {
    check(!isset($defaultTools[$restrictedTool]), "Restricted tool {$restrictedTool} must be hidden when switches are off");
}

// 3. Enabling each switch individually exposes strictly its mapped tools
foreach (ToolPermissions::ALL_GROUPS as $groupKey) {
    foreach (ToolPermissions::ALL_GROUPS as $resetKey) {
        Configuration::updateValue($resetKey, 0);
    }
    Configuration::updateValue($groupKey, 1);

    $activeTools = $discoverer->discover($moduleRoot, ['src/Tools'])->getTools();
    $expectedCount = count(ToolPermissions::BASE_READ_TOOLS) + count(ToolPermissions::toolsForGroup($groupKey));
    check(count($activeTools) === $expectedCount, "Switch {$groupKey} must unlock exact tool count ({$expectedCount}), got " . count($activeTools));
    foreach (ToolPermissions::toolsForGroup($groupKey) as $toolName) {
        check(isset($activeTools[$toolName]), "Switch {$groupKey} must expose {$toolName}");
    }
}

// 4. Fail-safe for unmapped custom tools: write tools blocked unless WRITE_CATALOG is enabled
Configuration::updateValue(ToolPermissions::WRITE_CATALOG, 0);
check(ToolPermissions::isToolAllowed('dwc_custom_future_write_tool', false) === false, 'Unmapped write tool must default-deny');
check(ToolPermissions::isToolAllowed('dwc_custom_future_tool_no_hint', null) === false, 'Unmapped tool without readOnlyHint=true must default-deny');
check(ToolPermissions::isToolAllowed('dwc_custom_future_read_tool', true) === true, 'Unmapped read-only tool is allowed');
Configuration::updateValue(ToolPermissions::WRITE_CATALOG, 1);
check(ToolPermissions::isToolAllowed('dwc_custom_future_write_tool', false) === true, 'Unmapped write tool allowed when WRITE_CATALOG is enabled');

// 5. Field-level privacy in StoreInfoTool (versions hidden unless PRIV_SYSTEM is enabled)
Configuration::updateValue(ToolPermissions::PRIV_SYSTEM, 0);
$storeInfo = (new StoreInfoTool())->getStoreInfo();
check(!isset($storeInfo['prestashop_version']) && !isset($storeInfo['php_version']), 'Versions must be hidden when PRIV_SYSTEM is off');
Configuration::updateValue(ToolPermissions::PRIV_SYSTEM, 1);
$storeInfoWithSys = (new StoreInfoTool())->getStoreInfo();
check(($storeInfoWithSys['prestashop_version'] ?? '') === '8.2.1' && isset($storeInfoWithSys['php_version']), 'Versions must appear when PRIV_SYSTEM is on');

// 6. Stored XSS & meta validation in DescriptionWriteTool
$descTool = new DescriptionWriteTool();
$xss = $descTool->updateProductDescription(10, '<script>alert(1)</script>', null);
check($xss['success'] === false, 'Script tags in description must be rejected');
$iframe = $descTool->updateProductDescription(10, null, '<iframe src="https://evil.tld"></iframe>');
check($iframe['success'] === false, 'Iframes must be rejected when PS_ALLOW_HTML_IFRAME is off');
$badMeta = $descTool->updateProductMeta(10, 'Title <script>', null);
check($badMeta['success'] === false, 'Disallowed characters in meta_title must be rejected');
$cleanDesc = $descTool->updateProductDescription(10, '<p><b>Perfume</b> floral</p>', null);
check($cleanDesc['success'] === true && (Product::$lastSaved?->description_short[1] ?? '') === '<p><strong>Perfume</strong> floral</p>', 'Clean HTML must be purified and saved');

echo "Permissions and security checks passed.\n";
