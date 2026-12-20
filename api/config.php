<?php
/** Shared by every API file: database connection, JSON responses, input checks and sessions. */
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_USER = 'root';
const DB_PASS = ''; // XAMPP default: no password
define('DB_NAME', getenv('CAMPUS_DB_NAME') ?: 'campus_complaints'); // the test script sets its own name

const STATUSES   = ['Pending', 'In Progress', 'Resolved', 'Rejected'];

// ---------- Database ----------

function connect(string $database = ''): PDO
{
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
    if ($database !== '') {
        $dsn .= ';dbname=' . $database;
    }
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

function db(): PDO
{
    static $pdo = null;
    return $pdo ??= connect(DB_NAME);
}

/** Runs a prepared statement and returns it. */
function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

// ---------- Responses ----------

function send(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $message, int $status = 422): never
{
    send(['error' => $message], $status);
}

/** Calls the handler registered for "METHOD action", e.g. "POST login". */
function route(array $handlers): never
{
    set_exception_handler(function (Throwable $e): void {
        error_log((string) $e);
        fail($e instanceof PDOException
            ? 'Database error. Check that MySQL is running and that database/setup.php has been opened once.'
            : 'Something went wrong on the server.', 500);
    });

    $key = $_SERVER['REQUEST_METHOD'] . ' ' . ($_GET['action'] ?? '');
    if (!isset($handlers[$key])) {
        fail('Unknown request.', 404);
    }
    $handlers[$key]();
    exit;
}

// ---------- Input ----------

function body(): array
{
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($data) ? $data : [];
}

/** Returns a trimmed text field, or stops with an error if its length is out of range. */
function text(array $source, string $key, string $label, int $min, int $max): string
{
    $value  = is_string($source[$key] ?? null) ? trim($source[$key]) : '';
    $length = mb_strlen($value);
    if ($length < $min) {
        fail($length === 0 ? "$label is required." : "$label must be at least $min characters.");
    }
    if ($length > $max) {
        fail("$label must be $max characters or fewer.");
    }
    return $value;
}

/** Returns a field that must be one of the allowed values. */
function choice(array $source, string $key, string $label, array $allowed): string
{
    $value = $source[$key] ?? '';
    if (!in_array($value, $allowed, true)) {
        fail("$label must be one of: " . implode(', ', $allowed) . '.');
    }
    return $value;
}

// ---------- Sessions ----------

function begin_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('campus_complaints');
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
        session_start(['use_strict_mode' => true]);
    }
}

/** Returns the signed-in user, or stops if nobody is signed in or the role does not match. */
function require_user(?string $role = null): array
{
    begin_session();
    $user = query(
        'SELECT id, name, email, reg_no, role FROM users WHERE id = ?',
        [$_SESSION['user_id'] ?? 0]
    )->fetch();

    if (!$user) {
        fail('Please sign in first.', 401);
    }
    if ($role !== null && $user['role'] !== $role) {
        fail('You do not have permission for this action.', 403);
    }
    return $user;
}