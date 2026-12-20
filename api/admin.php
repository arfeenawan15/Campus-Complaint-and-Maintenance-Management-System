<?php
/** Module 3: managing complaints and the summary report (admin only). */
declare(strict_types=1);

require_once __DIR__ . '/config.php';

route([
    'GET complaints'     => 'list_all',
    'GET summary'        => 'summary',
    'POST update_status' => 'update_status',
]);

function list_all(): void
{
    require_user('admin');
    $where  = ['1 = 1'];
    $params = [];

    foreach (['status' => 'c.status', 'category' => 'c.category_id'] as $filter => $column) {
        if (($_GET[$filter] ?? '') !== '') {
            $where[]  = "$column = ?";
            $params[] = (string) $_GET[$filter];
        }
    }

    send(['complaints' => query(
        'SELECT c.id, c.ticket_code, c.title, c.category_name, c.location, c.status, c.created_at,
                u.name AS student_name, u.reg_no
         FROM complaints c JOIN users u ON u.id = c.student_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY c.created_at DESC, c.id DESC',
        $params
    )->fetchAll()]);
}

function update_status(): void
{
    require_user('admin');
    $in      = body();
    $id      = (int) ($in['id'] ?? 0);
    $status  = choice($in, 'status', 'Status', STATUSES);
    $remarks = text($in, 'remarks', 'Remarks', 0, 500);

    db()->beginTransaction();
    $previous = query('SELECT status FROM complaints WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
    if ($previous === false) {
        fail('Complaint not found.', 404);
    }
    if ($previous === $status && $remarks === '') {
        fail("This complaint is already $status. Change the status or add a remark.", 409);
    }

    if ($previous !== $status) {
        query('UPDATE complaints SET status = ? WHERE id = ?', [$status, $id]);
    }
    if ($remarks !== '') {
        query('UPDATE complaints SET admin_remarks = ? WHERE id = ?', [$remarks, $id]);
    }
    db()->commit();

    send(['message' => $previous === $status ? 'Remark added.' : "Status changed from $previous to $status."]);
}

function summary(): void
{
    require_user('admin');

    $counts = "COUNT(c.id) AS total,
               COUNT(IF(c.status = 'Pending', 1, NULL))     AS pending,
               COUNT(IF(c.status = 'In Progress', 1, NULL)) AS in_progress,
               COUNT(IF(c.status = 'Resolved', 1, NULL))    AS resolved,
               COUNT(IF(c.status = 'Rejected', 1, NULL))    AS rejected";

    send([
        'totals'      => query("SELECT $counts FROM complaints c")->fetch(),
        'by_category' => query(
            "SELECT cat.name, $counts FROM categories cat
             LEFT JOIN complaints c ON c.category_id = cat.id GROUP BY cat.id, cat.name ORDER BY cat.name"
        )->fetchAll(),
    ]);
}
