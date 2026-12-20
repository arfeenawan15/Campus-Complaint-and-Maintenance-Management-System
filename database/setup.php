<?php
/**
 * Creates the database, tables and demo data.
 * Browser:  http://localhost/campus-complaints/database/setup.php
 * Terminal: php database/setup.php
 *
 * Safe to run again: if any account already exists, no data is changed.
 */
declare(strict_types=1);

require_once __DIR__ . '/../api/config.php';

header('Content-Type: text/plain; charset=utf-8');

// 1. Create the database and tables.
$schema = str_replace('campus_complaints', DB_NAME, file_get_contents(__DIR__ . '/schema.sql'));
$server = connect();
foreach (preg_split('/;\s*\R/', $schema) as $statement) {
    if (trim($statement) !== '') {
        $server->exec($statement);
    }
}

$pdo = db();
if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    exit("The database is already set up. No data was changed.\n");
}

// 2. Demo accounts.
$addUser = $pdo->prepare(
    'INSERT INTO users (name, email, reg_no, password_hash, role) VALUES (?, ?, ?, ?, ?)'
);
$newUser = function (string $name, string $email, string $regNo, string $password, string $role) use ($pdo, $addUser): int {
    $addUser->execute([$name, $email, $regNo, password_hash($password, PASSWORD_DEFAULT), $role]);
    return (int) $pdo->lastInsertId();
};
$admin = $newUser('Campus Maintenance Admin', 'admin@comsats.edu.pk', 'STAFF-ADMIN-01', 'admin123', 'admin');
$ali   = $newUser('Ali Raza', 'student@comsats.edu.pk', 'CUI/FA23-BSE-045/SWL', 'student123', 'student');
$sara  = $newUser('Sara Ahmed', 'sara@comsats.edu.pk', 'CUI/FA23-BSE-078/SWL', 'student123', 'student');

// 3. Demo complaints: student, category id, title, location, description, status, remarks, days ago.
$samples = [
    [$ali, 3, 'Broken chair armrests in Lecture Hall 3', 'Academic Block B, Lecture Hall 3', 'Four student chairs in the back row have detached writing tablets.', 'Resolved', 'Replaced damaged tablet arms with spare units from store.', 9],
    [$sara, 4, 'Tube lights flickering near corridor entrance', 'Library Building, Ground Floor', 'Two ceiling LED tube lights in the ground floor corridor blink continuously.', 'Resolved', 'LED fixtures replaced by campus electrician.', 7],
    [$ali, 1, 'Projector display flickering during lectures', 'Academic Block A, Room 204', 'The ceiling-mounted projector in Room 204 loses HDMI signal every 5 minutes.', 'In Progress', 'Technician assigned to inspect HDMI wall plate and cable.', 4],
    [$ali, 2, 'Three workstations fail to boot in SE Lab 2', 'CS Block, SE Lab 2', 'Systems 12, 13 and 14 show a blinking power LED and do not reach BIOS.', 'Pending', '', 2],
    [$sara, 5, 'Weak Wi-Fi signal in Final Year Project Room', 'CS Block, FYP Room 1', 'Campus Wi-Fi disconnects frequently when more than 10 students connect.', 'Pending', '', 1],
];

$addComplaint = $pdo->prepare(
    'INSERT INTO complaints (ticket_code, student_id, category_id, category_name, title, location, description,
                             status, admin_remarks, created_at)
     SELECT ?, ?, id, name, ?, ?, ?, ?, ?, NOW() - INTERVAL ? DAY
     FROM categories WHERE id = ?'
);
foreach ($samples as $i => [$student, $category, $title, $location, $description, $status, $remarks, $days]) {
    $code = sprintf('CMP-%s-%04d', date('Y'), $i + 1);
    $addComplaint->execute([$code, $student, $title, $location, $description, $status, $remarks, $days, $category]);
}

echo "Setup complete.\n\n";
echo "Admin:   admin@comsats.edu.pk / admin123\n";
echo "Student: student@comsats.edu.pk / student123\n";