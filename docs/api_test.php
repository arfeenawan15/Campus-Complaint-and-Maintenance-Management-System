<?php
/**
 * API tests. MySQL must be running. Run from the project folder:
 *     php docs/api_test.php
 * Uses its own temporary database and web server, so the real data is never touched.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit('Run this file from a terminal.');
}

const TEST_DB = 'campus_complaints_test';
const BASE    = 'http://127.0.0.1:8099/api/';

putenv('CAMPUS_DB_NAME=' . TEST_DB);
require __DIR__ . '/../api/config.php';

$root   = dirname(__DIR__);
$failed = 0;

/** Sends a request as the given person (each has their own cookies) and returns [status, json]. */
function call(string $who, string $path, ?array $data = null): array
{
    static $clients = [];
    if (!isset($clients[$who])) {
        $clients[$who] = curl_init();
        curl_setopt($clients[$who], CURLOPT_COOKIEFILE, '');
        curl_setopt($clients[$who], CURLOPT_RETURNTRANSFER, true);
    }
    curl_setopt($clients[$who], CURLOPT_URL, BASE . $path);
    if ($data === null) {
        curl_setopt($clients[$who], CURLOPT_HTTPGET, true);
    } else {
        curl_setopt($clients[$who], CURLOPT_POST, true);
        curl_setopt($clients[$who], CURLOPT_POSTFIELDS, json_encode($data));
    }
    $body = curl_exec($clients[$who]);
    return [curl_getinfo($clients[$who], CURLINFO_HTTP_CODE), json_decode((string) $body, true)];
}

function check(string $id, string $name, bool $passed, array $response): void
{
    global $failed;
    echo ($passed ? 'PASS' : 'FAIL') . "  $id  $name\n";
    if (!$passed) {
        $failed++;
        echo '      got ' . json_encode($response) . "\n";
    }
}

connect()->exec('DROP DATABASE IF EXISTS ' . TEST_DB);
$silent = [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], ['file', 'NUL', 'w']];
proc_close(proc_open([PHP_BINARY, "$root/database/setup.php"], $silent, $pipes));
$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:8099', '-t', $root], $silent, $pipes);

try {
    for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', 8099); $i++) {
        usleep(100_000);
    }

    $student = [
        'name' => 'Test Student', 'reg_no' => 'FA23-BSE-001',
        'email' => 'test@example.com', 'password' => 'secret1',
    ];
    $complaint = [
        'category_id' => 4, 'title' => 'Fan not working', 'location' => 'Room 204',
        'description' => 'The ceiling fan does not turn on.',
    ];

    // ---------- Positive cases ----------

    $r = call('student', 'auth.php?action=register', $student);
    check('TC-01', 'Student registers and is signed in', $r[0] === 201 && $r[1]['user']['role'] === 'student', $r);

    $r  = call('student', 'complaints.php?action=create', $complaint);
    $id = $r[1]['id'] ?? 0;
    check('TC-02', 'Student submits a complaint', $r[0] === 201 && str_starts_with($r[1]['ticket_code'], 'CMP-'), $r);

    $r = call('student', 'complaints.php?action=mine');
    check('TC-03', 'Student sees only their own complaints', $r[0] === 200 && count($r[1]['complaints']) === 1, $r);

    $update = ['id' => $id, 'status' => 'Resolved', 'remarks' => 'Capacitor replaced.'];
    call('admin', 'auth.php?action=login', ['email' => 'admin@comsats.edu.pk', 'password' => 'admin123']);
    call('admin', 'admin.php?action=update_status', $update);
    $r = call('student', "complaints.php?action=detail&id=$id");
    check('TC-04', 'Admin update is shown to the student',
        $r[1]['complaint']['status'] === 'Resolved' && $r[1]['complaint']['admin_remarks'] === 'Capacitor replaced.', $r);

    $r = call('admin', "admin.php?action=complaints&category=4");
    check('TC-05', 'Admin filters complaints by category', $r[0] === 200 && in_array($id, array_column($r[1]['complaints'], 'id'), true), $r);

    $r = call('admin', 'admin.php?action=summary');
    check('TC-06', 'Summary report counts are correct', $r[0] === 200 && $r[1]['totals']['total'] === 6 && $r[1]['totals']['resolved'] === 3, $r);

    // ---------- Negative cases ----------

    $r = call('guest', 'auth.php?action=register', $student);
    check('TC-07', 'Duplicate email is rejected', $r[0] === 409, $r);

    $r = call('guest', 'auth.php?action=login', ['email' => 'admin@comsats.edu.pk', 'password' => 'wrong']);
    check('TC-08', 'Wrong password is rejected', $r[0] === 401, $r);

    $r = call('student', 'complaints.php?action=create', ['title' => 'Fan'] + $complaint);
    check('TC-09', 'Title that is too short is rejected', $r[0] === 422, $r);

    $r = call('student', 'admin.php?action=update_status', $update);
    check('TC-10', 'Student cannot update a status', $r[0] === 403, $r);

    $r = call('student', 'complaints.php?action=detail&id=1');
    check('TC-11', 'Student cannot open another student\'s complaint', $r[0] === 403, $r);

    $r = call('admin', 'admin.php?action=update_status', ['remarks' => ''] + $update);
    check('TC-12', 'Update with no change is rejected', $r[0] === 409, $r);

    $r = call('guest', 'complaints.php?action=mine');
    check('TC-13', 'Signed-out visitor is rejected', $r[0] === 401, $r);

    $r = call('guest', 'auth.php?action=login', ['email' => 'test@example.com', 'password' => 'secret1', 'role' => 'admin']);
    check('TC-14', 'Student cannot sign in as admin', $r[0] === 403, $r);
} finally {
    proc_terminate($server);
    connect()->exec('DROP DATABASE IF EXISTS ' . TEST_DB);
}

echo $failed ? "\n$failed test(s) failed.\n" : "\nAll tests passed.\n";
exit($failed ? 1 : 0);
