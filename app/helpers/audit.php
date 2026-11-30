<?php
/** Record who did what. Never breaks the page if logging fails. */
function audit_log(string $action, string $entity, ?int $entityId = null, ?string $details = null): void
{
    try {
        $u = function_exists('auth_user') ? auth_user() : null;
        $uid = is_array($u) && isset($u['id']) ? (int)$u['id'] : null;
        $s = db()->prepare('INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip) VALUES (?,?,?,?,?,?)');
        $s->execute([
            $uid, $action, $entity, $entityId,
            $details !== null ? mb_substr($details, 0, 255) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        error_log('audit_log failed: ' . $e->getMessage());
    }
}