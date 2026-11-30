<?php
class AuditController
{
    public function __construct()
    {
        require_role('admin');
    }

    public function index(): void
    {
        $action = trim($_GET['action'] ?? '');
        $sql = 'SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id';
        $p = [];
        if ($action !== '') {
            $sql .= ' WHERE a.action = ?';
            $p[] = $action;
        }
        $s = db()->prepare($sql . ' ORDER BY a.id DESC LIMIT 300');
        $s->execute($p);
        $actions = db()->query('SELECT DISTINCT action FROM audit_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
        view('audit/index', ['title' => 'Audit Log', 'logs' => $s->fetchAll(), 'actions' => $actions, 'action' => $action]);
    }
}