<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Services\Db;

class AuditController extends Controller
{
    public function index(): void
    {
        $action = (string)($_GET['action'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $per = 20;
        $where = $action !== '' ? 'WHERE action = :a' : '';
        $params = $action !== '' ? [':a' => $action] : [];
        $total = (int)Db::value("SELECT COUNT(*) FROM audit_logs {$where}", $params);
        $offset = ($page - 1) * $per;
        $rows = Db::all("SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
                         {$where} ORDER BY a.id DESC LIMIT {$per} OFFSET {$offset}", $params);
        $this->render('admin/audit', [
            'pageTitle' => 'Audit log', 'rows' => $rows, 'action' => $action,
            'pager' => ['total' => $total, 'pages' => max(1, (int)ceil($total / $per)), 'page' => $page, 'per' => $per],
        ], 'admin');
    }
}
