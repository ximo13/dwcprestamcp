<?php
/**
 * DWC PrestaShop MCP - FilteredDiscoverer.
 *
 * Wraps the MCP SDK discoverer and filters out tools whose permission switch
 * is currently disabled in the Back Office, so disabled tools are neither
 * listed in tools/list nor callable via tools/call.
 *
 * @author  DWC
 * @license MIT
 */

namespace DWC\PrestaMcp\Server;

use DWC\PrestaMcp\Security\ToolPermissions;
use Mcp\Capability\Discovery\Discoverer;
use Mcp\Capability\Discovery\DiscovererInterface;
use Mcp\Capability\Discovery\DiscoveryState;

class FilteredDiscoverer implements DiscovererInterface
{
    private DiscovererInterface $inner;

    /** @var (callable(string, ?bool): bool)|null */
    private $filter;

    /**
     * @param (callable(string, ?bool): bool)|null $filter Optional custom predicate (toolName, readOnlyHint) => bool for testing.
     */
    public function __construct(?DiscovererInterface $inner = null, ?callable $filter = null)
    {
        $this->inner = $inner ?? new Discoverer();
        $this->filter = $filter;
    }

    public function discover(
        string $basePath,
        array $directories,
        array $excludeDirs = [],
        array $namePatterns = self::DEFAULT_NAME_PATERNS
    ): DiscoveryState {
        $discovered = $this->inner->discover($basePath, $directories, $excludeDirs, $namePatterns);
        $predicate = $this->filter ?? [ToolPermissions::class, 'isToolAllowed'];

        $allowedTools = [];
        foreach ($discovered->getTools() as $name => $reference) {
            $readOnlyHint = $reference->tool->annotations?->readOnlyHint;
            if ($predicate($name, $readOnlyHint)) {
                $allowedTools[$name] = $reference;
            }
        }

        return new DiscoveryState(
            $allowedTools,
            $discovered->getResources(),
            $discovered->getPrompts(),
            $discovered->getResourceTemplates()
        );
    }
}
