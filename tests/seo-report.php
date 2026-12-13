<?php
/** Standalone integration boundary checks; never bootstraps the store or Google. */
require dirname(__DIR__) . '/vendor/autoload.php';

class Context
{
    public static ?self $current = null;
    public ?object $shop = null;

    public static function getContext(): ?self
    {
        return self::$current;
    }
}

class Validate
{
    public static function isLoadedObject(object $object): bool
    {
        return $object->loaded ?? false;
    }
}

class Module
{
    public static bool $enabled = false;
    public static bool $loadable = true;
    public static int $loads = 0;

    public static function isEnabled(string $name): bool
    {
        return $name === 'dwcseo' && self::$enabled;
    }

    public static function getInstanceByName(string $name): self|false
    {
        ++self::$loads;
        return self::$loadable ? new self() : false;
    }
}

class DwcseoAiExport
{
    public static array $shops = [];
    public static bool $fail = false;

    public function build(int $shopId): string
    {
        self::$shops[] = $shopId;
        if (self::$fail) {
            throw new RuntimeException('Sensitive SQL/configuration details');
        }
        return '# SEO report';
    }
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$tool = new DWC\PrestaMcp\Tools\SeoReportTool();
check($tool->getSeoReport()['available'] === false, 'Missing context must be refused');
Context::$current = new Context();
foreach ([null, (object) ['id' => 0], (object) ['id' => 7, 'loaded' => false]] as $shop) {
    Context::$current->shop = $shop;
    check($tool->getSeoReport()['available'] === false, 'Invalid shop must be refused');
}
check(Module::$loads === 0, 'Invalid shops must not load DWC SEO');
Context::$current->shop = (object) ['id' => 7, 'loaded' => true];
check($tool->getSeoReport()['available'] === false, 'Disabled module must be refused');
check(Module::$loads === 0, 'Disabled module must not be loaded');
Module::$enabled = true;
Module::$loadable = false;
check($tool->getSeoReport()['available'] === false, 'Unavailable module must be handled');
check(DwcseoAiExport::$shops === [], 'Unavailable module must not export');
Module::$loadable = true;
check($tool->getSeoReport() === [
    'available' => true, 'shop_id' => 7, 'format' => 'markdown', 'report' => '# SEO report',
], 'Report must use the context shop and preserve the export');
check(DwcseoAiExport::$shops === [7], 'Only the context shop may be exported');
DwcseoAiExport::$fail = true;
$failed = $tool->getSeoReport();
check($failed['available'] === false, 'Export failure must be handled');
check(!str_contains(json_encode($failed), 'Sensitive'), 'Exception details must remain private');

$method = new ReflectionMethod($tool, 'getSeoReport');
check($method->getNumberOfParameters() === 0, 'Clients must not select another shop');
$attribute = $method->getAttributes(Mcp\Capability\Attribute\McpTool::class)[0]->newInstance();
check($attribute->name === 'dwc_get_seo_report', 'Tool must be discoverable by its public name');
check($attribute->annotations->readOnlyHint === true, 'Tool must be annotated read-only');
check($attribute->annotations->openWorldHint === false, 'Tool must be annotated offline');
$discovered = (new Mcp\Capability\Discovery\Discoverer())->discover(dirname(__DIR__), ['src/Tools']);
check(isset($discovered->getTools()['dwc_get_seo_report']), 'SDK discovery must register the SEO tool');
echo "SEO report boundary checks passed.\n";
