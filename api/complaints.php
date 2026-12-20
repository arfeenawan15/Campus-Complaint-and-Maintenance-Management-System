<?php
/** Module 2: submitting and tracking complaints. */
declare(strict_types=1);

require_once __DIR__ . '/config.php';

route([
    'GET categories' => 'list_categories',
    'GET mine'       => 'list_mine',
    'GET detail'     => 'show_detail',
    'POST create'    => 'create_complaint',
]);

function list_categories(): void
{
    require_user();
    send(['categories' => query('SELECT id, name, description FROM categories ORDER BY name')->fetchAll()]);
}

function list_mine(): void
{
    $user = require_user('student');
    send(['complaints' => query(
        'SELECT id, ticket_code, title, category_name, location, status, created_at
         FROM complaints WHERE student_id = ? ORDER BY created_at DESC, id DESC',
        [$user['id']]
    )->fetchAll()]);
}

/** One complaint. Students can only open their own. */
function show_detail(): void
{
    $user      = require_user();
    $complaint = query(
        'SELECT c.*, u.name AS student_name, u.email AS student_email, u.reg_no
         FROM complaints c JOIN users u ON u.id = c.student_id WHERE c.id = ?',
        [(int) ($_GET['id'] ?? 0)]
    )->fetch();

    if (!$complaint) {
        fail('Complaint not found.', 404);
    }
    if ($user['role'] === 'student' && $complaint['student_id'] !== $user['id']) {
        fail('You can only view your own complaints.', 403);
    }

    send(['complaint' => $complaint]);
}

function create_complaint(): void
{
    $user        = require_user('student');
    $in          = body();
    $title       = text($in, 'title', 'Title', 5, 120);
    $location    = text($in, 'location', 'Location', 3, 120);
    $description = text($in, 'description', 'Description', 10, 2000);
    $category = query(
        'SELECT id, name FROM categories WHERE id = ?',
        [(int) ($in['category_id'] ?? 0)]
    )->fetch();
    if (!$category) {
        fail('Choose a category.');
    }

    db()->beginTransaction();
    // The ticket code uses the new row's id, so a temporary code is stored first.
    query(
        'INSERT INTO complaints (ticket_code, student_id, category_id, category_name, title, location, description)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [uniqid('tmp-', true), $user['id'], $category['id'], $category['name'], $title, $location, $description]
    );
    $id   = (int) db()->lastInsertId();
    $code = sprintf('CMP-%s-%04d', date('Y'), $id);
    query('UPDATE complaints SET ticket_code = ? WHERE id = ?', [$code, $id]);
    db()->commit();

    send(['id' => $id, 'ticket_code' => $code], 201);
}
