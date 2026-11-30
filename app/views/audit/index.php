<?php
// Readable names for the action codes stored in audit_logs. Unknown codes fall back to a cleaned-up version.
$auditLabels = [
    'login'         => 'Login',
    'logout'        => 'Logout',
    'create'        => 'Created',
    'bulk_create'   => 'Bulk created',
    'update'        => 'Updated',
    'delete'        => 'Deleted',
    'approve'       => 'Approved',
    'print'         => 'Printed',
    'pdf'           => 'PDF downloaded',
    'revoke'        => 'Revoked',
    'import'        => 'Imported',
    'password_reset' => 'Password reset',
    'backup'        => 'Backup',
    'ai_question'   => 'AI question',
    'ai_print_list' => 'AI print list',
    'ai_draft_list' => 'AI draft list',
    'ai_review'     => 'AI draft check',
];
$auditLabel = fn(string $a): string => $auditLabels[$a] ?? ucfirst(str_replace('_', ' ', $a));
$auditItem  = fn(string $e): string => $e === 'ai' ? 'AI assistant' : $e;
?>
<style>
    .aud-tag { display: inline-block; font-size: 11px; font-weight: 700; padding: 1px 7px; margin-right: 6px;
        border-radius: 10px; background: #e8eefb; color: #1b3a6b; vertical-align: 1px; }
</style>
<div class="card">
    <div class="card-head">
        <form method="get" class="filters">
            <input type="hidden" name="r" value="audit/index">
            <select name="action">
                <option value="">All actions</option>
                <?php foreach ($actions as $a): ?>
                    <option value="<?= e($a) ?>" <?= $a === $action ? 'selected' : '' ?>><?= e($auditLabel((string)$a)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn">Filter</button>
        </form>
        <span class="muted">Latest 300 entries</span>
    </div>
    <table>
        <tr><th>When</th><th>User</th><th>Action</th><th>Item</th><th>Details</th><th>IP</th></tr>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td><?= e($l['created_at']) ?></td>
                <td><?= e($l['user_name'] ?? 'unknown') ?></td>
                <td>
                    <?php if (strpos((string)$l['action'], 'ai_') === 0): ?><span class="aud-tag">AI</span><?php endif; ?>
                    <?= e($auditLabel((string)$l['action'])) ?>
                </td>
                <td><?= e($auditItem((string)$l['entity'])) ?><?= $l['entity_id'] ? ' #' . (int)$l['entity_id'] : '' ?></td>
                <td><?= e($l['details'] ?? '') ?></td>
                <td><?= e($l['ip'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$logs): ?><tr><td colspan="6" class="muted">No activity recorded yet.</td></tr><?php endif; ?>
    </table>
</div>