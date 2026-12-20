<?php
/** Module 1: registration, sign in and sign out. */
declare(strict_types=1);

require_once __DIR__ . '/config.php';

route([
    'GET me'        => fn() => send(['user' => require_user()]),
    'POST login'    => 'login',
    'POST register' => 'register',
    'POST logout'   => 'logout',
]);

function login(): void
{
    $in       = body();
    $email    = strtolower(text($in, 'email', 'Email', 1, 120));
    $password = (string) ($in['password'] ?? '');

    $user = query('SELECT id, password_hash, role FROM users WHERE email = ?', [$email])->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        fail('Invalid email or password.', 401);
    }
    // The sign-in page sends the chosen role, which must match the account.
    if (isset($in['role']) && $in['role'] !== $user['role']) {
        fail($user['role'] === 'admin'
            ? 'This is an admin account. Choose Admin to sign in.'
            : 'This is a student account. Choose Student to sign in.', 403);
    }
    sign_in((int) $user['id']);
}

function register(): void
{
    $in       = body();
    $name     = text($in, 'name', 'Full name', 2, 80);
    $regNo    = text($in, 'reg_no', 'Registration number', 3, 60);
    $email    = strtolower(text($in, 'email', 'Email', 5, 120));
    $password = (string) ($in['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail('Enter a valid email address.');
    }
    if (strlen($password) < 6) {
        fail('Password must be at least 6 characters.');
    }
    if (query('SELECT 1 FROM users WHERE email = ?', [$email])->fetch()) {
        fail('An account with this email already exists.', 409);
    }

    // Public registration can only create students.
    query(
        "INSERT INTO users (name, email, reg_no, password_hash, role) VALUES (?, ?, ?, ?, 'student')",
        [$name, $email, $regNo, password_hash($password, PASSWORD_DEFAULT)]
    );
    sign_in((int) db()->lastInsertId(), 201);
}

function logout(): void
{
    begin_session();
    $_SESSION = [];
    session_destroy();
    send(['message' => 'Signed out.']);
}

function sign_in(int $userId, int $status = 200): never
{
    begin_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    send(['user' => require_user()], $status);
}