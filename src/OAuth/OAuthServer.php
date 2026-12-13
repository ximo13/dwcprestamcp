<?php
/**
 * DWC PrestaShop MCP - OAuthServer.
 *
 * Minimal OAuth 2.1 authorization server so remote AI clients that only speak
 * OAuth (Claude.ai, ChatGPT…) can connect: discovery metadata (RFC 9728,
 * RFC 8414 and an OpenID-style document), dynamic client registration
 * (RFC 7591) and Client ID Metadata Documents (CIMD, the client_id is an
 * https URL describing the client), authorization code with mandatory PKCE S256 and rotating
 * refresh tokens. The merchant approves a client by entering the module's
 * access key on the consent page, so no employee password is involved.
 *
 * Endpoints are served by oauth.php through PATH_INFO (oauth.php/token…),
 * which works without URL rewriting; the module .htaccess maps the
 * /.well-known/ discovery URLs onto them.
 *
 * @author  DWC
 * @license MIT
 */

namespace DWC\PrestaMcp\OAuth;

use DWC\PrestaMcp\Http\McpHttpHandler;

class OAuthServer
{
    public const SCOPE = 'mcp';

    public static function handle(): void
    {
        $action = self::action();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
            self::cors();
            http_response_code(204);
            exit;
        }

        switch ($action) {
            case 'oauth-protected-resource':
                self::json(200, self::protectedResourceMetadata());
                // no break
            case 'oauth-authorization-server':
            case 'openid-configuration':
                self::json(200, self::authorizationServerMetadata());
                // no break
            case 'jwks':
                self::json(200, ['keys' => []]);
                // no break
            case 'register':
                self::register();
                // no break
            case 'authorize':
                self::authorize();
                // no break
            case 'token':
                self::token();
                // no break
            default:
                self::json(404, ['error' => 'not_found']);
        }
    }

    /** Base URL of the module, with a trailing slash. */
    public static function moduleUrl(): string
    {
        $context = \Context::getContext();
        if ($context !== null && $context->shop !== null) {
            return $context->shop->getBaseURL(true, true) . 'modules/dwcprestamcp/';
        }

        return \Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . 'modules/dwcprestamcp/';
    }

    /**
     * The issuer is oauth.php itself, so clients that append the discovery
     * path (oauth.php/.well-known/openid-configuration…) reach it through
     * PATH_INFO without any rewrite rule; the root .htaccess rules only add
     * the domain-root variants.
     */
    public static function issuer(): string
    {
        return self::moduleUrl() . 'oauth.php';
    }

    public static function resourceMetadataUrl(): string
    {
        return self::moduleUrl() . 'oauth.php/oauth-protected-resource';
    }

    /**
     * @return array<string, mixed>
     */
    public static function protectedResourceMetadata(): array
    {
        return [
            'resource' => self::moduleUrl() . 'mcp.php',
            'authorization_servers' => [self::issuer()],
            'scopes_supported' => [self::SCOPE],
            'bearer_methods_supported' => ['header'],
            'resource_name' => (string) \Configuration::get('PS_SHOP_NAME'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function authorizationServerMetadata(): array
    {
        $base = self::moduleUrl() . 'oauth.php/';

        return [
            'issuer' => self::issuer(),
            'authorization_endpoint' => $base . 'authorize',
            'token_endpoint' => $base . 'token',
            'registration_endpoint' => $base . 'register',
            'jwks_uri' => $base . 'jwks',
            'scopes_supported' => [self::SCOPE],
            'response_types_supported' => ['code'],
            'response_modes_supported' => ['query'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'code_challenge_methods_supported' => ['S256'],
            'subject_types_supported' => ['public'],
            'id_token_signing_alg_values_supported' => ['RS256'],
            'authorization_response_iss_parameter_supported' => true,
            'client_id_metadata_document_supported' => true,
        ];
    }

    private static function action(): string
    {
        $path = (string) ($_SERVER['PATH_INFO'] ?? '');
        if ($path === '' && isset($_GET['action']) && is_string($_GET['action'])) {
            $path = $_GET['action'];
        }
        $parts = array_values(array_filter(explode('/', $path), static function (string $s): bool {
            return $s !== '';
        }));

        return $parts === [] ? '' : strtolower((string) end($parts));
    }

    private static function register(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            self::json(405, ['error' => 'invalid_request', 'error_description' => 'Use POST.']);
        }
        $body = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($body)) {
            self::json(400, ['error' => 'invalid_client_metadata', 'error_description' => 'Body must be a JSON object.']);
        }
        $uris = $body['redirect_uris'] ?? null;
        if (!is_array($uris) || $uris === [] || count($uris) > 10) {
            self::json(400, ['error' => 'invalid_redirect_uri', 'error_description' => 'redirect_uris is required (1-10 URIs).']);
        }
        foreach ($uris as $uri) {
            if (!is_string($uri) || !self::isAllowedRedirectUri($uri)) {
                self::json(400, ['error' => 'invalid_redirect_uri', 'error_description' => 'Redirect URIs must use https, or http on localhost.']);
            }
        }
        $name = isset($body['client_name']) && is_string($body['client_name']) ? trim($body['client_name']) : '';
        if ($name === '') {
            $name = (string) parse_url((string) $uris[0], PHP_URL_HOST);
        }

        $clientId = OAuthStore::registerClient($name, $uris);

        self::json(201, [
            'client_id' => $clientId,
            'client_id_issued_at' => time(),
            'client_name' => $name,
            'redirect_uris' => array_values($uris),
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => 'none',
            'scope' => self::SCOPE,
        ]);
    }

    private static function isMetadataUrl(string $clientId): bool
    {
        return strncmp($clientId, 'https://', 8) === 0 && strlen($clientId) <= 255;
    }

    /**
     * Fetch a Client ID Metadata Document: the client_id is an https URL that
     * returns JSON with the same client_id, a name and its redirect URIs.
     *
     * @return array{client_id:string,client_name:string,redirect_uris:string[]}|null
     */
    private static function fetchMetadataClient(string $url): ?array
    {
        $parts = parse_url($url);
        $host = is_array($parts) ? (string) ($parts['host'] ?? '') : '';
        $port = is_array($parts) && isset($parts['port']) ? (int) $parts['port'] : 443;
        if ($host === '' || isset($parts['fragment']) || $port < 1) {
            return null;
        }
        $ip = self::resolvePublicIp($host);
        if ($ip === null) {
            return null;
        }
        $body = self::httpGet($url, $host, $port, $ip);
        $doc = is_string($body) ? json_decode($body, true) : null;
        if (!is_array($doc) || ($doc['client_id'] ?? null) !== $url || !is_array($doc['redirect_uris'] ?? null)) {
            self::log('Client metadata document rejected: ' . $url . ' (' . ($body === null ? 'download failed' : 'invalid document') . ')');

            return null;
        }
        $uris = [];
        foreach ($doc['redirect_uris'] as $uri) {
            if (is_string($uri) && self::isAllowedRedirectUri($uri)) {
                $uris[] = $uri;
            }
        }
        if ($uris === []) {
            return null;
        }
        $name = isset($doc['client_name']) && is_string($doc['client_name']) && trim($doc['client_name']) !== '' ? trim($doc['client_name']) : $host;

        return ['client_id' => $url, 'client_name' => $name, 'redirect_uris' => $uris];
    }

    /**
     * GET a small JSON document. cURL first (with pinned IPv4 to prevent DNS
     * rebinding and IPv6 SSRF bypasses): many hosts disable allow_url_fopen,
     * which silently broke file_get_contents. Both send a User-Agent, since
     * some origins reject requests without one.
     */
    private static function httpGet(string $url, string $host, int $port, string $ip): ?string
    {
        $ua = 'DWC-PrestaMCP (+' . \Tools::getShopDomainSsl(true) . ')';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_RESOLVE => [$host . ':' . $port . ':' . $ip],
                CURLOPT_USERAGENT => $ua,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            if (is_string($body) && $code === 200 && strlen($body) <= 65536) {
                return $body;
            }
            self::log('cURL GET ' . $url . ' failed: HTTP ' . $code . ($error !== '' ? ', ' . $error : ''));

            return null;
        }
        if (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
            $ctx = stream_context_create([
                'http' => ['method' => 'GET', 'timeout' => 5, 'follow_location' => 0, 'user_agent' => $ua, 'header' => "Accept: application/json\r\n", 'ignore_errors' => false],
                'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
            ]);
            $body = @file_get_contents($url, false, $ctx, 0, 65536);
            if (is_string($body)) {
                return $body;
            }
        }

        return null;
    }

    private static function log(string $message): void
    {
        if (class_exists('PrestaShopLogger')) {
            \PrestaShopLogger::addLog('[dwcprestamcp] ' . $message, 2);
        }
    }

    /**
     * Resolve a host to a public IPv4 address, refusing private or reserved
     * ranges (SSRF). Returns null if any resolved IPv4 is non-public.
     */
    private static function resolvePublicIp(string $host): ?string
    {
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ips = [$host];
        } elseif (filter_var($host, FILTER_VALIDATE_IP)) {
            return null;
        } else {
            $ips = gethostbynamel($host) ?: [];
        }
        if ($ips === []) {
            return null;
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
        }

        return $ips[0];
    }

    private static function isAllowedRedirectUri(string $uri): bool
    {
        $parts = parse_url($uri);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || isset($parts['fragment'])) {
            return false;
        }
        if ($parts['scheme'] === 'https') {
            return true;
        }

        return $parts['scheme'] === 'http' && in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '[::1]'], true);
    }

    private static function authorize(): void
    {
        $post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        $p = static function (string $name) use ($post): string {
            $src = $post ? $_POST : $_GET;

            return isset($src[$name]) && is_string($src[$name]) ? trim($src[$name]) : '';
        };

        $clientId = $p('client_id');
        $redirectUri = $p('redirect_uri');
        $client = $clientId === '' ? null : (self::isMetadataUrl($clientId) ? self::fetchMetadataClient($clientId) : OAuthStore::getClient($clientId));
        if ($client === null) {
            self::errorPage(self::t('Unknown application. Remove the connector in your AI client and add it again.'));
        }
        if ($redirectUri === '' && count($client['redirect_uris']) === 1) {
            $redirectUri = $client['redirect_uris'][0];
        }
        if (!in_array($redirectUri, $client['redirect_uris'], true)) {
            self::errorPage(self::t('The redirect address does not match the registered application.'));
        }

        $state = $p('state');
        if ($p('response_type') !== 'code') {
            self::redirect($redirectUri, ['error' => 'unsupported_response_type', 'state' => $state]);
        }
        $challenge = $p('code_challenge');
        if ($challenge === '' || $p('code_challenge_method') !== 'S256' || !preg_match('/^[A-Za-z0-9_-]{43,128}$/', $challenge)) {
            self::redirect($redirectUri, ['error' => 'invalid_request', 'error_description' => 'PKCE with S256 is required.', 'state' => $state]);
        }

        $params = [
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            'scope' => $p('scope'),
            'resource' => $p('resource'),
        ];

        $error = '';
        if ($post) {
            if ($p('decision') === 'deny') {
                self::redirect($redirectUri, ['error' => 'access_denied', 'state' => $state]);
            }
            $expected = (string) \Configuration::get(McpHttpHandler::TOKEN_KEY);
            if ($expected !== '' && hash_equals($expected, $p('access_key'))) {
                if (self::isMetadataUrl($clientId)) {
                    OAuthStore::saveMetadataClient($clientId, $client['client_name'], $client['redirect_uris']);
                }
                $code = OAuthStore::createCode($clientId, $redirectUri, $challenge, self::SCOPE);
                self::redirect($redirectUri, ['code' => $code, 'state' => $state]);
            }
            self::log('Failed OAuth authorization attempt for client ' . $clientId . ' from ' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            usleep(500000);
            $error = self::t('The access key is not correct.');
        }

        self::consentPage($client['client_name'], $redirectUri, $params, $error);
    }

    private static function token(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            self::json(405, ['error' => 'invalid_request', 'error_description' => 'Use POST.']);
        }
        $p = static function (string $name): string {
            return isset($_POST[$name]) && is_string($_POST[$name]) ? trim($_POST[$name]) : '';
        };
        $grant = $p('grant_type');

        if ($grant === 'authorization_code') {
            $row = OAuthStore::consumeCode($p('code'));
            if ($row === null) {
                self::json(400, ['error' => 'invalid_grant', 'error_description' => 'Invalid or expired code.']);
            }
            if ($p('client_id') !== '' && $p('client_id') !== $row['client_id']) {
                self::json(400, ['error' => 'invalid_grant', 'error_description' => 'Code was issued to another client.']);
            }
            if ($p('redirect_uri') !== '' && $p('redirect_uri') !== $row['redirect_uri']) {
                self::json(400, ['error' => 'invalid_grant', 'error_description' => 'redirect_uri mismatch.']);
            }
            $verifier = $p('code_verifier');
            $computed = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
            if ($verifier === '' || !hash_equals($row['code_challenge'], $computed)) {
                self::json(400, ['error' => 'invalid_grant', 'error_description' => 'PKCE verification failed.']);
            }
            self::tokenResponse($row['client_id'], $row['scope']);
        }

        if ($grant === 'refresh_token') {
            $row = OAuthStore::consumeRefreshToken($p('refresh_token'));
            if ($row === null || ($p('client_id') !== '' && $p('client_id') !== $row['client_id'])) {
                self::json(400, ['error' => 'invalid_grant', 'error_description' => 'Invalid or expired refresh token.']);
            }
            self::tokenResponse($row['client_id'], $row['scope']);
        }

        self::json(400, ['error' => 'unsupported_grant_type']);
    }

    private static function tokenResponse(string $clientId, string $scope): void
    {
        $tokens = OAuthStore::issueTokens($clientId, $scope);
        self::json(200, [
            'access_token' => $tokens['access_token'],
            'token_type' => 'Bearer',
            'expires_in' => OAuthStore::ACCESS_TTL,
            'refresh_token' => $tokens['refresh_token'],
            'scope' => $scope,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    private static function redirect(string $uri, array $params): void
    {
        $params['iss'] = self::issuer();
        $params = array_filter($params, static function (string $v): bool {
            return $v !== '';
        });
        header('Cache-Control: no-store');
        header('Location: ' . $uri . (strpos($uri, '?') === false ? '?' : '&') . http_build_query($params));
        http_response_code(302);
        exit;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function json(int $status, array $data): void
    {
        self::cors();
        http_response_code($status);
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    private static function cors(): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, MCP-Protocol-Version');
    }

    /** Spanish texts of the consent page; any other language gets English. */
    private const ES = [
        'Unknown application. Remove the connector in your AI client and add it again.' => 'Aplicación desconocida. Elimina el conector en tu cliente de IA y vuelve a añadirlo.',
        'The redirect address does not match the registered application.' => 'La dirección de retorno no coincide con la aplicación registrada.',
        'The access key is not correct.' => 'La clave de acceso no es correcta.',
        'Connect %s to %s' => 'Conectar %s con %s',
        'This application is asking for access to your store tools (products, orders, customers). Some tools can modify store data.' => 'Esta aplicación pide acceso a las herramientas de tu tienda (productos, pedidos, clientes). Algunas herramientas pueden modificar datos de la tienda.',
        'You will be sent back to: %s' => 'Después volverás a: %s',
        'Access key (module configuration page in the back office)' => 'Clave de acceso (página de configuración del módulo en el back office)',
        'Allow access' => 'Permitir acceso',
        'Cancel' => 'Cancelar',
    ];

    private static function t(string $text): string
    {
        $context = \Context::getContext();
        $iso = ($context !== null && $context->language !== null) ? (string) $context->language->iso_code : '';

        return $iso === 'es' && isset(self::ES[$text]) ? self::ES[$text] : $text;
    }

    private static function errorPage(string $message): void
    {
        self::page('<p class="error">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>', 400);
    }

    /**
     * @param array<string, string> $params
     */
    private static function consentPage(string $clientName, string $redirectUri, array $params, string $error): void
    {
        $e = static function (string $s): string {
            return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        };
        $hidden = '';
        foreach ($params as $k => $v) {
            $hidden .= '<input type="hidden" name="' . $e($k) . '" value="' . $e($v) . '">';
        }
        $host = (string) parse_url($redirectUri, PHP_URL_HOST);
        $shop = (string) \Configuration::get('PS_SHOP_NAME');

        $html = '<h1>' . $e(sprintf(self::t('Connect %s to %s'), $clientName !== '' ? $clientName : $host, $shop)) . '</h1>'
            . '<p>' . $e(self::t('This application is asking for access to your store tools (products, orders, customers). Some tools can modify store data.')) . '</p>'
            . '<p class="muted">' . $e(sprintf(self::t('You will be sent back to: %s'), $host)) . '</p>'
            . ($error !== '' ? '<p class="error">' . $e($error) . '</p>' : '')
            . '<form method="post" autocomplete="off">' . $hidden
            . '<label for="k">' . $e(self::t('Access key (module configuration page in the back office)')) . '</label>'
            . '<input id="k" type="password" name="access_key" required autofocus>'
            . '<div class="actions"><button type="submit" name="decision" value="allow">' . $e(self::t('Allow access')) . '</button>'
            . '<button type="submit" name="decision" value="deny" class="secondary" formnovalidate>' . $e(self::t('Cancel')) . '</button></div>'
            . '</form>';

        self::page($html, 200);
    }

    private static function page(string $body, int $status): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Frame-Options: DENY');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self' https: http://localhost:* http://127.0.0.1:*; frame-ancestors 'none'");
        echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . htmlspecialchars((string) \Configuration::get('PS_SHOP_NAME'), ENT_QUOTES, 'UTF-8') . '</title><style>'
            . 'body{font-family:system-ui,sans-serif;background:#f4f5f7;color:#222;margin:0;padding:16px}'
            . 'main{max-width:440px;margin:8vh auto;background:#fff;border-radius:12px;padding:28px;box-shadow:0 2px 12px rgba(0,0,0,.08)}'
            . 'h1{font-size:1.3rem;margin:0 0 12px}.muted{color:#666;font-size:.9rem}.error{color:#b00020;font-weight:600}'
            . 'label{display:block;margin:16px 0 6px;font-weight:600}input[type=password]{width:100%;box-sizing:border-box;padding:10px;border:1px solid #ccc;border-radius:8px;font-size:1rem}'
            . '.actions{display:flex;gap:10px;margin-top:18px}button{flex:1;padding:11px;border:0;border-radius:8px;background:#111;color:#fff;font-size:1rem;cursor:pointer}'
            . 'button.secondary{background:#e5e7eb;color:#111}'
            . '</style></head><body><main>' . $body . '</main></body></html>';
        exit;
    }
}
