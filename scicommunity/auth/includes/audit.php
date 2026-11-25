<?php
/**
 * Audit log: records who did what and when.
 * Only stores the user id, an action code, a short detail and the IP address,
 * so no extra personal data is kept. Only admins can view the log.
 */

function log_action(PDO $pdo, ?int $user_id, string $action, ?string $detail = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO audit_log (user_id, action, detail, ip_address) VALUES (:uid, :action, :detail, :ip)'
    );
    $stmt->execute([
        ':uid'    => $user_id,
        ':action' => substr($action, 0, 50),
        ':detail' => $detail === null ? null : substr($detail, 0, 255),
        ':ip'     => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}
