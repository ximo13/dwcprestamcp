<?php
/**
 * DWC PrestaShop MCP - OAuthStore.
 *
 * Persistence for the built-in OAuth 2.1 authorization server: registered
 * clients (dynamic client registration), one-time authorization codes and
 * access/refresh tokens. Codes and tokens are stored only as SHA-256 hashes.
 *
 * @author  DWC
 * @license MIT
 */

namespace DWC\PrestaMcp\OAuth;

class OAuthStore
{
    public const ACCESS_TTL = 3600;

    public const REFRESH_TTL = 7776000; // 90 days

    public const CODE_TTL = 600;

    public static function install(): bool
    {
        $db = \Db::getInstance();
        $engine = defined('_MYSQL_ENGINE_') ? _MYSQL_ENGINE_ : 'InnoDB';

        return $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'dwcmcp_oauth_client` (
                `client_id` VARCHAR(255) NOT NULL,
                `client_name` VARCHAR(255) NOT NULL DEFAULT \'\',
                `redirect_uris` TEXT NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`client_id`)
            ) ENGINE=' . $engine . ' DEFAULT CHARSET=utf8mb4')
            && $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'dwcmcp_oauth_code` (
                `code_hash` CHAR(64) NOT NULL,
                `client_id` VARCHAR(255) NOT NULL,
                `redirect_uri` TEXT NOT NULL,
                `code_challenge` VARCHAR(128) NOT NULL,
                `scope` VARCHAR(255) NOT NULL DEFAULT \'\',
                `expires_at` DATETIME NOT NULL,
                PRIMARY KEY (`code_hash`)
            ) ENGINE=' . $engine . ' DEFAULT CHARSET=utf8mb4')
            && $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'dwcmcp_oauth_token` (
                `token_hash` CHAR(64) NOT NULL,
                `type` VARCHAR(16) NOT NULL,
                `client_id` VARCHAR(255) NOT NULL,
                `scope` VARCHAR(255) NOT NULL DEFAULT \'\',
                `expires_at` DATETIME NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`token_hash`),
                KEY `client_id` (`client_id`)
            ) ENGINE=' . $engine . ' DEFAULT CHARSET=utf8mb4');
    }

    /**
     * 2.13.0: client ids can be URLs (Client ID Metadata Documents).
     */
    public static function widenClientId(): bool
    {
        $db = \Db::getInstance();
        foreach (['dwcmcp_oauth_client', 'dwcmcp_oauth_code', 'dwcmcp_oauth_token'] as $table) {
            if (!$db->execute('ALTER TABLE `' . _DB_PREFIX_ . $table . '` MODIFY `client_id` VARCHAR(255) NOT NULL')) {
                return false;
            }
        }

        return true;
    }

    public static function uninstall(): bool
    {
        $db = \Db::getInstance();

        return $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'dwcmcp_oauth_client`, `' . _DB_PREFIX_ . 'dwcmcp_oauth_code`, `' . _DB_PREFIX_ . 'dwcmcp_oauth_token`');
    }

    public static function randomToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Count dynamic client registrations created within the last $seconds
     * seconds, used to rate-limit unauthenticated /register flooding.
     */
    public static function recentClientRegistrationsCount(int $seconds = 3600): int
    {
        $seconds = max(60, $seconds);

        return (int) \Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_client`
             WHERE date_add >= (NOW() - INTERVAL ' . $seconds . ' SECOND)'
        );
    }

    /**
     * @param string[] $redirectUris
     */
    public static function registerClient(string $name, array $redirectUris): string
    {
        $db = \Db::getInstance();
        // Purge stale registrations (> 1 day) that hold no unexpired tokens or codes.
        $db->execute(
            'DELETE c FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_client` c
             LEFT JOIN `' . _DB_PREFIX_ . 'dwcmcp_oauth_token` t ON t.client_id = c.client_id AND t.expires_at >= NOW()
             LEFT JOIN `' . _DB_PREFIX_ . 'dwcmcp_oauth_code` o ON o.client_id = c.client_id AND o.expires_at >= NOW()
             WHERE t.token_hash IS NULL AND o.code_hash IS NULL AND c.date_add < (NOW() - INTERVAL 1 DAY)'
        );

        $clientId = 'dwc_' . bin2hex(random_bytes(16));
        $db->insert('dwcmcp_oauth_client', [
            'client_id' => pSQL($clientId),
            'client_name' => pSQL(mb_substr($name, 0, 255)),
            'redirect_uris' => pSQL((string) json_encode(array_values($redirectUris), JSON_UNESCAPED_SLASHES)),
            'date_add' => date('Y-m-d H:i:s'),
        ]);

        return $clientId;
    }

    /**
     * Remember a client known by its metadata document URL (CIMD), so it shows
     * among the connected applications.
     *
     * @param string[] $redirectUris
     */
    public static function saveMetadataClient(string $clientId, string $name, array $redirectUris): void
    {
        \Db::getInstance()->execute(
            'INSERT INTO `' . _DB_PREFIX_ . 'dwcmcp_oauth_client` (client_id, client_name, redirect_uris, date_add)
             VALUES (\'' . pSQL($clientId) . '\', \'' . pSQL(mb_substr($name, 0, 255)) . '\', \'' . pSQL((string) json_encode(array_values($redirectUris), JSON_UNESCAPED_SLASHES)) . '\', NOW())
             ON DUPLICATE KEY UPDATE client_name = VALUES(client_name), redirect_uris = VALUES(redirect_uris)'
        );
    }

    /**
     * @return array{client_id:string,client_name:string,redirect_uris:string[]}|null
     */
    public static function getClient(string $clientId): ?array
    {
        $row = \Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_client` WHERE client_id = \'' . pSQL($clientId) . '\'');
        if (!is_array($row) || $row === []) {
            return null;
        }
        $uris = json_decode((string) $row['redirect_uris'], true);

        return [
            'client_id' => (string) $row['client_id'],
            'client_name' => (string) $row['client_name'],
            'redirect_uris' => is_array($uris) ? array_map('strval', $uris) : [],
        ];
    }

    public static function createCode(string $clientId, string $redirectUri, string $codeChallenge, string $scope): string
    {
        $code = self::randomToken();
        \Db::getInstance()->insert('dwcmcp_oauth_code', [
            'code_hash' => hash('sha256', $code),
            'client_id' => pSQL($clientId),
            'redirect_uri' => pSQL($redirectUri),
            'code_challenge' => pSQL($codeChallenge),
            'scope' => pSQL($scope),
            'expires_at' => date('Y-m-d H:i:s', time() + self::CODE_TTL),
        ]);

        return $code;
    }

    /**
     * Fetch and delete (single use) an unexpired authorization code.
     *
     * @return array<string, string>|null
     */
    public static function consumeCode(string $code): ?array
    {
        $db = \Db::getInstance();
        $hash = hash('sha256', $code);
        $row = $db->getRow('SELECT * FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_code` WHERE code_hash = \'' . pSQL($hash) . '\'');
        $db->execute('DELETE FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_code` WHERE code_hash = \'' . pSQL($hash) . '\' OR expires_at < NOW()');
        if (!is_array($row) || $row === [] || strtotime((string) $row['expires_at']) < time()) {
            return null;
        }

        return array_map('strval', $row);
    }

    /**
     * Issue a new access + refresh token pair.
     *
     * @return array{access_token:string,refresh_token:string}
     */
    public static function issueTokens(string $clientId, string $scope): array
    {
        $access = self::randomToken();
        $refresh = self::randomToken();
        self::storeToken($access, 'access', $clientId, $scope, self::ACCESS_TTL);
        self::storeToken($refresh, 'refresh', $clientId, $scope, self::REFRESH_TTL);

        return ['access_token' => $access, 'refresh_token' => $refresh];
    }

    /**
     * Fetch and delete (rotation) an unexpired refresh token.
     *
     * @return array<string, string>|null
     */
    public static function consumeRefreshToken(string $token): ?array
    {
        $db = \Db::getInstance();
        $hash = hash('sha256', $token);
        $row = $db->getRow('SELECT * FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_token` WHERE token_hash = \'' . pSQL($hash) . '\' AND type = \'refresh\'');
        if (!is_array($row) || $row === []) {
            return null;
        }
        $db->execute('DELETE FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_token` WHERE token_hash = \'' . pSQL($hash) . '\'');

        return strtotime((string) $row['expires_at']) >= time() ? array_map('strval', $row) : null;
    }

    public static function isValidAccessToken(string $token): bool
    {
        if ($token === '') {
            return false;
        }

        return (bool) \Db::getInstance()->getValue(
            'SELECT 1 FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_token`
             WHERE token_hash = \'' . pSQL(hash('sha256', $token)) . '\' AND type = \'access\' AND expires_at >= NOW()'
        );
    }

    /**
     * Clients that still hold an unexpired token.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function connectedClients(): array
    {
        $rows = \Db::getInstance()->executeS(
            'SELECT c.client_id, c.client_name, c.date_add, MAX(t.date_add) AS last_token
             FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_client` c
             INNER JOIN `' . _DB_PREFIX_ . 'dwcmcp_oauth_token` t ON t.client_id = c.client_id AND t.expires_at >= NOW()
             GROUP BY c.client_id, c.client_name, c.date_add
             ORDER BY last_token DESC'
        );

        return is_array($rows) ? $rows : [];
    }

    /**
     * Revoke every token of one client, or of all clients when null.
     */
    public static function revoke(?string $clientId): bool
    {
        $db = \Db::getInstance();
        $where = $clientId === null ? '1' : 'client_id = \'' . pSQL($clientId) . '\'';

        return $db->execute('DELETE FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_token` WHERE ' . $where)
            && $db->execute('DELETE FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_code` WHERE ' . $where);
    }

    private static function storeToken(string $token, string $type, string $clientId, string $scope, int $ttl): void
    {
        $db = \Db::getInstance();
        $db->insert('dwcmcp_oauth_token', [
            'token_hash' => hash('sha256', $token),
            'type' => $type,
            'client_id' => pSQL($clientId),
            'scope' => pSQL($scope),
            'expires_at' => date('Y-m-d H:i:s', time() + $ttl),
            'date_add' => date('Y-m-d H:i:s'),
        ]);
        $db->execute('DELETE FROM `' . _DB_PREFIX_ . 'dwcmcp_oauth_token` WHERE expires_at < NOW()');
    }
}
