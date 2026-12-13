<?php
/** Standalone MCP access boundary checks; no live database or GeoIP module required. */
require dirname(__DIR__) . '/vendor/autoload.php';

class Context
{
    public static ?self $current = null;
    public ?object $shop = null;
    public static function getContext(): ?self { return self::$current; }
}
class Validate
{
    public static function isLoadedObject(object $object): bool { return $object->loaded ?? false; }
}
class Module
{
    public static bool $enabled = false;
    public static Module|false $instance = false;
    public static int $loads = 0;
    public static function isEnabled(string $name): bool { return $name === 'dwcgeoipsecurity' && self::$enabled; }
    public static function getInstanceByName(string $name): self|false { ++self::$loads; return self::$instance; }
}
class Dwcgeoipsecurity extends Module
{
    public static array $calls = [];
    public static bool $fail = false;
    public function getSecurityReport(int $shopId, int $days, int $limit): array
    {
        self::$calls[] = [$shopId, $days, $limit];
        if (self::$fail) { throw new RuntimeException('PRIVATE SQL details'); }
        return ['shop_id' => $shopId];
    }
}
function check(bool $value, string $message): void
{
    if (!$value) { throw new RuntimeException($message); }
}
$tool = new DWC\PrestaMcp\Tools\GeoIpSecurityReportTool();
check(!$tool->getGeoIpSecurityReport()['available'], 'Missing context must be refused');
Context::$current = new Context();
foreach ([null, (object) ['id' => 0], (object) ['id' => 7, 'loaded' => false]] as $shop) {
    Context::$current->shop = $shop;
    check(!$tool->getGeoIpSecurityReport()['available'], 'Invalid shop must be refused');
}
check(Module::$loads === 0, 'Invalid shops must not load the module');
Context::$current->shop = (object) ['id' => 7, 'loaded' => true];
check(!$tool->getGeoIpSecurityReport()['available'], 'Disabled module must be refused');
check(Module::$loads === 0, 'Disabled module must not load');
Module::$enabled = true;
check(!$tool->getGeoIpSecurityReport()['available'], 'Missing module must be handled');
Module::$instance = new Module();
check(!$tool->getGeoIpSecurityReport()['available'], 'Incompatible module must be handled');
Module::$instance = new Dwcgeoipsecurity();
check($tool->getGeoIpSecurityReport()['available'], 'Enabled compatible module must work');
$tool->getGeoIpSecurityReport(999, 999);
$tool->getGeoIpSecurityReport(-1, -1);
check(Dwcgeoipsecurity::$calls === [[7, 30, 40], [7, 90, 100], [7, 1, 0]], 'Shop scope and bounds must be enforced');
Dwcgeoipsecurity::$fail = true;
$error = $tool->getGeoIpSecurityReport();
check(!$error['available'] && !str_contains(json_encode($error), 'PRIVATE'), 'Errors must not expose details');
$method = new ReflectionMethod($tool, 'getGeoIpSecurityReport');
check(array_map(fn ($p) => $p->getName(), $method->getParameters()) === ['days', 'event_limit'], 'No client shop selector is allowed');
$attribute = $method->getAttributes(Mcp\Capability\Attribute\McpTool::class)[0]->newInstance();
check($attribute->annotations->readOnlyHint && !$attribute->annotations->openWorldHint, 'Tool must be read-only and offline');
$discovery = (new Mcp\Capability\Discovery\Discoverer())->discover(dirname(__DIR__), ['src/Tools']);
check(isset($discovery->getTools()['dwc_get_geoip_security_report']), 'SDK must discover the new tool');
echo "GeoIP MCP boundary checks passed.\n";
