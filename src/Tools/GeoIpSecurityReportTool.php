<?php

namespace DWC\PrestaMcp\Tools;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

class GeoIpSecurityReportTool
{
    /**
     * Read the global GeoIP protection settings and the connection shop's statistics.
     * Access follows the MCP transport's existing authentication.
     *
     * @param int $days Statistics lookback, 1-90 UTC calendar days including today.
     * @param int $event_limit Latest retained events, 0-100; independent of days. 0 omits events.
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'dwc_get_geoip_security_report',
        title: 'Get DWC GeoIP security report',
        description: 'Reads dwcgeoipsecurity protection settings (global), allowed/blocked countries, bot policy and the current connection shop\'s traffic totals, top countries, engines, daily series and recent retained events. Statistics use UTC days; recent events are independent of that period. Excludes secrets, IP addresses, paths and user agents. Does not change protection, initialize tokens, import logs or contact external services. Requires dwcgeoipsecurity enabled with its reporting API.',
        annotations: new ToolAnnotations(readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false)
    )]
    public function getGeoIpSecurityReport(
        #[Schema(type: 'integer', minimum: 1, maximum: 90)]
        int $days = 30,
        #[Schema(type: 'integer', minimum: 0, maximum: 100)]
        int $event_limit = 40
    ): array {
        $shop = \Context::getContext()?->shop;
        if ($shop === null || (int) $shop->id <= 0 || !\Validate::isLoadedObject($shop)) {
            return ['available' => false, 'message' => 'A valid shop context is required.'];
        }
        $shopId = (int) $shop->id;

        try {
            if (!\Module::isEnabled('dwcgeoipsecurity')) {
                return ['available' => false, 'shop_id' => $shopId, 'message' => 'DWC GeoIP Security is not enabled for this shop.'];
            }
            $module = \Module::getInstanceByName('dwcgeoipsecurity');
            if (!$module instanceof \Dwcgeoipsecurity || !method_exists($module, 'getSecurityReport')) {
                return ['available' => false, 'shop_id' => $shopId, 'message' => 'Update DWC GeoIP Security to a version providing the reporting API.'];
            }

            return [
                'available' => true,
                'shop_id' => $shopId,
                'report' => $module->getSecurityReport($shopId, max(1, min(90, $days)), max(0, min(100, $event_limit))),
            ];
        } catch (\Throwable $e) {
            return ['available' => false, 'shop_id' => $shopId, 'message' => 'The GeoIP security report could not be read. Check the module installation and statistics tables.'];
        }
    }
}
