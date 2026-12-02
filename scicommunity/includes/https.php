<?php
/**
 * HTTPS on XAMPP (Harjinder, Week 6, DevOps).
 * Dr Howard, Week 6: connections must be protected with TLS. XAMPP's Apache already listens on port 443
 * with a self-signed certificate for localhost, so https://localhost/scicommunity/ works on every laptop.
 *
 * Turn it on in config.php:   const FORCE_HTTPS = true;
 * Then every http:// address is sent to the same https:// address (301), the session cookie gets the
 * Secure flag and the HSTS header is sent (security.php). Leave it false on a laptop where port 443 is
 * blocked; the team status page shows whether HTTPS works.
 */

function enforce_https(): void
{
    if (!defined('FORCE_HTTPS') || FORCE_HTTPS !== true || PHP_SAPI === 'cli' || is_https()) {
        return;
    }
    $host = preg_replace('/[^a-z0-9.\-:\[\]]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');   // no header injection
    $host = preg_replace('/:\d+$/', '', $host);                                             // drop :80 or :8080
    header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

/** For status.php: can this laptop open the app over HTTPS? */
function https_check(): string
{
    if (is_https()) {
        return 'on (this page is on HTTPS)';
    }
    $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false], 'http' => ['timeout' => 3]]);
    $fp  = @stream_socket_client('ssl://127.0.0.1:443', $no, $msg, 3, STREAM_CLIENT_CONNECT, $ctx);
    if ($fp) {
        fclose($fp);
        return 'available at https://localhost' . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\') . '/'
            . (defined('FORCE_HTTPS') && FORCE_HTTPS ? '' : ' (set FORCE_HTTPS to true in config.php to always use it)');
    }
    return 'not available: Apache is not listening on port 443 on this laptop';
}
