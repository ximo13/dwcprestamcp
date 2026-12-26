<?php
/** Standalone module tools boundary and security checks; no live database required. */
require dirname(__DIR__) . '/vendor/autoload.php';

if (!defined('_DB_PREFIX_')) {
    define('_DB_PREFIX_', 'ps_');
}
if (!function_exists('pSQL')) {
    function pSQL(string $s, bool $htmlOK = false): string { return addslashes($s); }
}

class Configuration
{
    public static array $updated = [];
    public static function get(string $key): mixed { return 1; }
    public static function updateValue(string $key, mixed $values, bool $html = false, ?int $idShopGroup = null, ?int $idShop = null): bool
    {
        self::$updated[] = [$key, $values, $html, $idShop];
        return true;
    }
}
class Context
{
    public ?object $language = null;
    public ?object $shop = null;
    public static function getContext(): self
    {
        $c = new self();
        $c->language = (object) ['id' => 1];
        $c->shop = (object) ['id' => 3];
        return $c;
    }
}
class Db
{
    public static array $rows = [];
    public static array|false $row = false;
    public static string|false $value = false;
    public static function getInstance(): self { return new self(); }
    public function executeS(string $sql): array { return self::$rows; }
    public function getRow(string $sql): array|false { return self::$row; }
    public function getValue(string $sql): string|false { return self::$value; }
}
class Module
{
    public static function getInstanceByName(string $name): self|false { return false; }
}

function check(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

$read = new DWC\PrestaMcp\Tools\ModuleTools();
$write = new DWC\PrestaMcp\Tools\ModuleConfigWriteTool();

// 1. dwcprestamcp and payment modules (Redsys, PayPal, etc.) must be blocked for both read and write
check(!$read->getModuleConfig('dwcprestamcp')['found'], 'Reading dwcprestamcp config must be refused');
check(!$write->updateModuleConfig('dwcprestamcp', [['key' => 'DWCPRESTAMCP_TOKEN', 'value' => 'x']], true)['success'], 'Writing dwcprestamcp config must be refused');
check(!$read->getModuleConfig('redsys')['found'], 'Reading Redsys config must be refused');
check(!$read->getModuleConfig('paypal')['found'], 'Reading PayPal config must be refused');
check(!$write->updateModuleConfig('redsys', [['key' => 'REDSYS_FUC', 'value' => '123']], true)['success'], 'Writing Redsys config must be refused');

// 2. Sensitive keys must be redacted on read
Db::$value = '42';
Db::$rows = [
    ['name' => 'MYMOD_ENABLED', 'value' => '1', 'id_shop' => '3', 'date_upd' => '2026-01-01'],
    ['name' => 'MYMOD_API_KEY', 'value' => 'super-secret-123', 'id_shop' => '3', 'date_upd' => '2026-01-01'],
    ['name' => 'MYMOD_SMTP_PASSWD', 'value' => 'p@ss', 'id_shop' => null, 'date_upd' => '2026-01-01'],
];
$cfg = $read->getModuleConfig('mymod');
check($cfg['found'] === true && $cfg['count'] === 3, 'Should return module config keys');
check($cfg['settings'][0]['value'] === '1' && $cfg['settings'][0]['redacted'] === false, 'Normal key must be readable');
check($cfg['settings'][1]['value'] === '[REDACTED]' && $cfg['settings'][1]['redacted'] === true, 'API key must be redacted');
check($cfg['settings'][2]['value'] === '[REDACTED]' && $cfg['settings'][2]['redacted'] === true, 'Password key must be redacted');

// 3. Sensitive, core and cross-module keys/prefixes must be blocked
Db::$row = ['value' => 'old'];
check(!$write->updateModuleConfig('mymod', [['key' => 'MYMOD_SECRET_TOKEN', 'value' => 'x']], true)['success'], 'Sensitive key write must be refused');
check(!$write->updateModuleConfig('mymod', [['key' => 'PS_SHOP_DOMAIN', 'value' => 'evil.tld']], true)['success'], 'Core key write must be refused');
check(!$write->updateModuleConfig('mymod', [['key' => 'PS_USE_HTMLPURIFIER', 'value' => '0']], true)['success'], 'Unlisted core key write via module pretext must be refused');
check(!$write->updateModuleConfig('mymod', [['key' => 'OTHERMOD_ENABLED', 'value' => '0']], true)['success'], 'Cross-module key write must be refused');
check(!$write->updateModuleConfig('mymod', [['key' => 'MOLLIE_ACCOUNT', 'value' => 'x']], true)['success'], 'Payment gateway key write must be refused');
check(!$read->getModuleConfig('mymod', 'PS_')['found'], 'Dumping core PS_* config via prefix parameter must be refused');
check(!$read->getModuleConfig('mymod', 'MOLLIE_')['found'], 'Dumping payment module config via prefix parameter must be refused');

// 4. Non-existent key must be refused
Db::$row = false;
check(!$write->updateModuleConfig('mymod', [['key' => 'MYMOD_UNKNOWN', 'value' => '1']], true)['success'], 'Unknown key write must be refused');

// 5. Two-step preview vs confirm=true
Db::$row = ['value' => '10'];
$preview = $write->updateModuleConfig('mymod', [['key' => 'MYMOD_LIMIT', 'value' => '20']], false);
check($preview['success'] === true && $preview['applied'] === false && $preview['preview'] === true, 'confirm=false must only preview');
check(Configuration::$updated === [], 'confirm=false must not write to Configuration');

$applied = $write->updateModuleConfig('mymod', [['key' => 'MYMOD_LIMIT', 'value' => '20']], true);
check($applied['success'] === true && $applied['applied'] === true, 'confirm=true must apply');
check(Configuration::$updated === [['MYMOD_LIMIT', '20', false, 3]], 'Configuration::updateValue must be called with shop scope and html=false');

// 6. SDK discovery and annotations
$discovered = (new Mcp\Capability\Discovery\Discoverer())->discover(dirname(__DIR__), ['src/Tools']);
$tools = $discovered->getTools();
foreach (['dwc_list_modules', 'dwc_get_module_info', 'dwc_get_module_config', 'dwc_update_module_config'] as $name) {
    check(isset($tools[$name]), "SDK must discover {$name}");
}
check($tools['dwc_list_modules']->tool->annotations->readOnlyHint === true, 'dwc_list_modules must be read-only');
check($tools['dwc_update_module_config']->tool->annotations->readOnlyHint === false, 'dwc_update_module_config must be write');
check($tools['dwc_update_module_config']->tool->annotations->destructiveHint === true, 'dwc_update_module_config must be marked destructive');

echo "Module tools boundary checks passed.\n";
