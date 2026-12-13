<?php

namespace DWC\PrestaMcp\Tools;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Schema\ToolAnnotations;

/** Reads DWC SEO through its existing offline AI export. */
class SeoReportTool
{
    /**
     * Read the SEO report for the connection's shop, without refreshing Google.
     * Authentication is provided by the MCP transport, like the other tools.
     * No shop ID is accepted from the client: another shop cannot be selected.
     *
     * @return array<string, bool|int|string>
     */
    #[McpTool(
        name: 'dwc_get_seo_report',
        title: 'Get DWC SEO report',
        description: 'Reads the current shop\'s DWC SEO report: catalog health, improvement opportunities, cached Search Console and GA4 metrics, daily history and top pages. Returns Markdown with Google refresh dates, up to 50 opportunities, 50 pages and 56 days. Requires dwcseo enabled. Does not refresh Google, change data or expose credentials.',
        annotations: new ToolAnnotations(
            readOnlyHint: true,
            destructiveHint: false,
            idempotentHint: true,
            openWorldHint: false
        )
    )]
    public function getSeoReport(): array
    {
        $shop = \Context::getContext()?->shop;
        if ($shop === null || (int) $shop->id <= 0 || !\Validate::isLoadedObject($shop)) {
            return ['available' => false, 'message' => 'A valid shop context is required.'];
        }

        $shopId = (int) $shop->id;
        if (!\Module::isEnabled('dwcseo')) {
            return ['available' => false, 'shop_id' => $shopId, 'message' => 'DWC SEO is not enabled for this shop.'];
        }

        try {
            // Loading the module also loads its export and audit classes.
            $module = \Module::getInstanceByName('dwcseo');
            if (!$module || !class_exists('DwcseoAiExport')) {
                return ['available' => false, 'shop_id' => $shopId, 'message' => 'This DWC SEO version does not provide the AI export.'];
            }

            return [
                'available' => true,
                'shop_id' => $shopId,
                'format' => 'markdown',
                'report' => (new \DwcseoAiExport())->build($shopId),
            ];
        } catch (\Throwable $e) {
            // Do not expose exception details (SQL, paths or configuration) to clients.
            return ['available' => false, 'shop_id' => $shopId, 'message' => 'The DWC SEO report could not be read. Check the module installation and its report tables.'];
        }
    }
}
