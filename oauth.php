<?php
/**
 * DWC PrestaShop MCP - OAuth 2.1 endpoints (physical file).
 *
 * Serves discovery metadata, client registration, the consent page and the
 * token endpoint for AI clients that connect with OAuth (Claude.ai, ChatGPT…):
 *   oauth.php/authorize, oauth.php/token, oauth.php/register…
 * See DWC\PrestaMcp\OAuth\OAuthServer.
 *
 * @author  DWC
 * @license MIT
 */

require_once dirname(__FILE__) . '/../../config/config.inc.php';
require_once dirname(__FILE__) . '/../../init.php';

$autoload = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'server_error', 'error_description' => 'MCP dependencies are not installed.']);
    exit;
}
require_once $autoload;

DWC\PrestaMcp\OAuth\OAuthServer::handle();
