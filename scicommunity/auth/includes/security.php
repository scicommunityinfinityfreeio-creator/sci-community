<?php
/**
 * Browser security headers and form protection (Amit, Week 6).
 * Called from start_secure_session(), which every PHP page runs before any output.
 *
 *  - Content-Security-Policy: scripts only from this site, Bootstrap's CDN and the QR code library,
 *    plus inline scripts that carry this request's nonce. Stops injected <script> tags from running.
 *  - X-Content-Type-Options: nosniff, so an uploaded file can never be run as a script.
 *  - X-Frame-Options / frame-ancestors: no other site can show SCI Community inside a frame.
 *  - Referrer-Policy and Permissions-Policy: share as little as possible with other sites.
 *  - X-Robots-Tag: search engines must not index student profiles or posts.
 *  - Strict-Transport-Security: only sent when the page is already on HTTPS.
 */

function csp_nonce(): string
{
    static $nonce = null;
    return $nonce ??= base64_encode(random_bytes(16));
}

/** Use inside an inline script tag:  <script<?= csp_nonce_attr() ?>> */
function csp_nonce_attr(): string
{
    return ' nonce="' . csp_nonce() . '"';
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    $n = csp_nonce();
    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'nonce-$n' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
        . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
        . "img-src 'self' data:; font-src 'self' https://cdn.jsdelivr.net; "
        . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('X-Robots-Tag: noindex, nofollow');
    header_remove('X-Powered-By');   // do not tell attackers the PHP version
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

/** Hidden field for every form that changes data. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token()) . '">';
}

/**
 * Stops the request if the CSRF token is missing or wrong (Dr Howard, Week 6: posting, commenting,
 * following, joining and RSVPs must all check it). The failure is written to the audit log.
 */
function require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf($_POST['csrf'] ?? null)) {
        if (function_exists('log_action') && function_exists('get_db')) {
            log_action(get_db(), isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
                'CSRF_REJECTED', $_SERVER['REQUEST_URI'] ?? '');
        }
        http_response_code(400);
        exit('This form has expired. Go back, refresh the page and try again.');
    }
}

/** Escapes text for HTML output. Every post, comment and name is printed through this. */
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
