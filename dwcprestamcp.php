<?php
/**
 * DWC PrestaShop MCP - Standalone MCP server for PrestaShop.
 *
 * @author    DWC
 * @license   MIT
 *
 * This module embeds its own MCP (Model Context Protocol) server, powered by the
 * open-source mcp/sdk (Apache-2.0). It exposes your store to AI agents over its
 * own authenticated HTTP endpoint and does NOT depend on the official
 * ps_mcp_server module. Independent community project, not affiliated with
 * PrestaShop SA.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

// Load the bundled MCP SDK and this module's classes, if installed.
$dwcAutoload = __DIR__ . '/vendor/autoload.php';
if (is_file($dwcAutoload)) {
    require_once $dwcAutoload;
}

use DWC\PrestaMcp\OAuth\OAuthStore;

class Dwcprestamcp extends Module
{
    /** @var string Configuration key holding the Bearer token. */
    public const TOKEN_KEY = 'DWCPRESTAMCP_TOKEN';

    public const URL_TOKEN_KEY = 'DWCPRESTAMCP_URL_TOKEN';

    private const HTACCESS_START = '# ~~dwcprestamcp-oauth~~ start';

    private const HTACCESS_END = '# ~~dwcprestamcp-oauth~~ end';

    public function __construct()
    {
        $this->name = 'dwcprestamcp';
        $this->tab = 'administration';
        $this->version = '2.15.0';
        $this->author = 'DWC';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '8.2.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('DWC PrestaShop MCP', [], 'Modules.Dwcprestamcp.Admin');
        $this->description = $this->trans(
            'Standalone MCP server: expose your store to AI agents over its own authenticated endpoint.',
            [],
            'Modules.Dwcprestamcp.Admin'
        );
        $this->confirmUninstall = $this->trans(
            'Are you sure? This will remove the MCP endpoint and its access token.',
            [],
            'Modules.Dwcprestamcp.Admin'
        );
    }

    public function install(): bool
    {
        $ok = parent::install()
            && $this->regenerateToken()
            && OAuthStore::install()
            && $this->registerHook('actionHtaccessCreate');
        if ($ok) {
            self::updateRootHtaccess(true);
        }

        return $ok;
    }

    public function uninstall(): bool
    {
        Configuration::deleteByName(self::TOKEN_KEY);
        Configuration::deleteByName(self::URL_TOKEN_KEY);
        OAuthStore::uninstall();
        self::updateRootHtaccess(false);
        self::clearSessionDir();

        return parent::uninstall();
    }

    private static function clearSessionDir(): void
    {
        $sessionDir = rtrim((string) _PS_CACHE_DIR_, '/') . '/dwcprestamcp_mcp_sessions';
        if (!is_dir($sessionDir)) {
            return;
        }
        $entries = @scandir($sessionDir);
        if (is_array($entries)) {
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $path = $sessionDir . '/' . $entry;
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }
        @rmdir($sessionDir);
    }

    /**
     * Generate a new random Bearer token and store it.
     */
    public function regenerateToken(): bool
    {
        try {
            $token = bin2hex(random_bytes(32));
        } catch (\Exception $e) {
            $token = hash('sha256', uniqid((string) mt_rand(), true) . microtime());
        }

        return (bool) Configuration::updateValue(self::TOKEN_KEY, $token);
    }

    /**
     * Add (or remove) the rules that serve the OAuth discovery documents
     * under the module (modules/dwcprestamcp/.well-known/...) and, when the
     * shop lives at the domain root, at /.well-known/..., where most clients
     * look first. They sit outside PrestaShop's "~~start~~/~~end~~" block, so
     * regenerating the .htaccess keeps them. They live here and not in the
     * module's own .htaccess because some hosts reject rewrite rules there.
     */
    public static function updateRootHtaccess(bool $add): bool
    {
        $file = _PS_ROOT_DIR_ . '/.htaccess';
        if (!is_file($file) || !is_writable($file)) {
            return false;
        }
        $content = (string) file_get_contents($file);
        $content = (string) preg_replace('/' . preg_quote(self::HTACCESS_START, '/') . '.*?' . preg_quote(self::HTACCESS_END, '/') . '\R*/s', '', $content);
        if ($add) {
            $content = self::rootHtaccessRules() . "\n" . $content;
        }

        return file_put_contents($file, $content) !== false;
    }

    /**
     * The OAuth discovery block for the root .htaccess.
     */
    public static function rootHtaccessRules(): string
    {
        $atDomainRoot = __PS_BASE_URI__ === '/';

        return self::HTACCESS_START . "\n"
            . "<IfModule mod_rewrite.c>\n"
            . "RewriteEngine on\n"
            . "RewriteRule ^modules/dwcprestamcp/\\.well-known/(oauth-authorization-server|openid-configuration|oauth-protected-resource)(/.*)?$ modules/dwcprestamcp/oauth.php/$1 [L]\n"
            . ($atDomainRoot ? "RewriteRule ^\\.well-known/(oauth-authorization-server|openid-configuration)(/modules/dwcprestamcp(/oauth\\.php)?)?/?$ modules/dwcprestamcp/oauth.php/$1 [L]\n"
                . "RewriteRule ^\\.well-known/oauth-protected-resource(/modules/dwcprestamcp(/mcp\\.php)?)?/?$ modules/dwcprestamcp/oauth.php/oauth-protected-resource [L]\n" : '')
            . "</IfModule>\n"
            . self::HTACCESS_END . "\n";
    }

    /**
     * Whether the root .htaccess currently holds the up-to-date OAuth rules.
     */
    public static function rootHtaccessOk(): bool
    {
        $file = _PS_ROOT_DIR_ . '/.htaccess';

        return is_file($file) && strpos((string) file_get_contents($file), self::rootHtaccessRules()) !== false;
    }

    /**
     * PrestaShop rewrote the root .htaccess (SEO & URLs, friendly URLs...):
     * put the OAuth rules back.
     */
    public function hookActionHtaccessCreate(): void
    {
        self::updateRootHtaccess(true);
    }

    /**
     * Absolute URL of the MCP HTTP endpoint (the URL to give an MCP client).
     *
     * Uses the physical endpoint file (modules/dwcprestamcp/mcp.php), which
     * ships its own .htaccess to survive WAF rules that block the friendly-URL
     * dispatcher on some hosts. Falls back to the friendly URL if the shop
     * context is unavailable.
     */
    public function getEndpointUrl(): string
    {
        $shop = $this->context->shop;
        if ($shop !== null) {
            return $shop->getBaseURL(true, true) . 'modules/' . $this->name . '/mcp.php';
        }

        return $this->context->link->getModuleLink($this->name, 'mcp', [], true);
    }

    /**
     * Module configuration page: endpoint URL, token, and a client snippet.
     */
    public function getContent(): string
    {
        $output = '';

        if (Tools::isSubmit('submitDwcRegenerateToken')) {
            if ($this->regenerateToken()) {
                $output .= $this->displayConfirmation($this->trans('A new token has been generated.', [], 'Modules.Dwcprestamcp.Admin'));
            } else {
                $output .= $this->displayError($this->trans('Could not generate a new token.', [], 'Modules.Dwcprestamcp.Admin'));
            }
        }

        if (Tools::isSubmit('submitDwcRevokeOAuth')) {
            $clientId = (string) Tools::getValue('dwc_client_id');
            OAuthStore::revoke($clientId === '' ? null : $clientId);
            $output .= $this->displayConfirmation($this->trans('Access revoked.', [], 'Modules.Dwcprestamcp.Admin'));
        }

        if (Tools::isSubmit('submitDwcUrlToken')) {
            Configuration::updateValue(self::URL_TOKEN_KEY, (int) Tools::getValue('dwc_url_token'));
            $output .= $this->displayConfirmation($this->trans('Settings updated.', [], 'Admin.Notifications.Success'));
        }

        if (!is_file(__DIR__ . '/vendor/autoload.php')) {
            $output .= $this->displayWarning($this->trans(
                'MCP dependencies are missing. Run "composer install" inside modules/dwcprestamcp before using the endpoint.',
                [],
                'Modules.Dwcprestamcp.Admin'
            ));
        }

        // Self-heal the OAuth discovery rules: an install without the rules
        // (root .htaccess not writable at the time, or rewritten later)
        // leaves ChatGPT unable to detect OAuth.
        if (!self::rootHtaccessOk() && !(self::updateRootHtaccess(true) && self::rootHtaccessOk())) {
            $output .= $this->displayWarning($this->trans(
                'The OAuth discovery rules could not be written to the shop\'s root .htaccess (file not writable), so clients like ChatGPT cannot detect OAuth. Make the root .htaccess writable and reopen this page, or add these lines at the top of it:',
                [],
                'Modules.Dwcprestamcp.Admin'
            ) . '<pre>' . htmlspecialchars(self::rootHtaccessRules()) . '</pre>');
        }

        $endpoint = $this->getEndpointUrl();
        $token = (string) Configuration::get(self::TOKEN_KEY);

        $clientSnippet = json_encode([
            'mcpServers' => [
                'prestashop-dwc' => [
                    'url' => $endpoint,
                    'headers' => ['Authorization' => 'Bearer ' . $token],
                ],
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        $this->context->smarty->assign([
            'dwc_endpoint' => $endpoint,
            'dwc_token' => $token,
            'dwc_client_snippet' => $clientSnippet,
            'dwc_oauth_clients' => is_file(__DIR__ . '/vendor/autoload.php') ? OAuthStore::connectedClients() : [],
            'dwc_url_token_enabled' => (bool) Configuration::get(self::URL_TOKEN_KEY),
            'dwc_endpoint_with_key' => $endpoint . '?key=' . rawurlencode($token),
            'dwc_regenerate_action' => AdminController::$currentIndex . '&configure=' . $this->name . '&token=' . Tools::getAdminTokenLite('AdminModules'),
        ]);

        return $output . $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }
}
