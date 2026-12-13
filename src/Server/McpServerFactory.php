<?php
/**
 * DWC PrestaShop MCP - McpServerFactory.
 *
 * @author  DWC
 * @license MIT
 */

namespace DWC\PrestaMcp\Server;

use Mcp\Server;
use Mcp\Server\Session\FileSessionStore;

/**
 * Builds the standalone MCP server for this module.
 *
 * The server is powered by the open-source mcp/sdk (Apache-2.0) and discovers
 * tool classes under src/Tools annotated with #[McpTool] & co. It has no
 * dependency on the official ps_mcp_server module.
 */
class McpServerFactory
{
    public const SERVER_NAME = 'DWC PrestaShop MCP';

    private string $moduleDir;

    private string $version;

    public function __construct(string $moduleDir, string $version)
    {
        $this->moduleDir = rtrim($moduleDir, '/');
        $this->version = $version;
    }

    /**
     * Build a full (session-aware) server. Used by the HTTP transport (with a
     * persistent file session store so sessions survive across requests) and by
     * the STDIO transport for local clients such as Claude Desktop.
     *
     * @param string|null $sessionDir Writable directory for persisting sessions.
     *                                When null, sessions live in memory (fine for
     *                                a single long-lived STDIO process).
     */
    public function buildServer(?string $sessionDir = null): Server
    {
        $builder = $this->builder();

        if ($sessionDir !== null) {
            if (!is_dir($sessionDir)) {
                @mkdir($sessionDir, 0770, true);
            }
            $builder->setSession(new FileSessionStore($sessionDir));
        }

        return $builder->build();
    }

    private function builder(): Server\Builder
    {
        return Server::builder()
            ->setServerInfo(
                self::SERVER_NAME,
                $this->version,
                'Standalone MCP server for PrestaShop by DWC.'
            )
            // Discover tool/prompt/resource classes under src/Tools.
            ->setDiscovery($this->moduleDir, ['src/Tools']);
    }
}
