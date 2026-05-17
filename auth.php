<?php
// ══════════════════════════════════════════════
// auth.php  —  POST /auth.php?action=register|login
// ══════════════════════════════════════════════
require 'config.php';

$action = $_GET['action'] ?? '';
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

// ── REGISTER ────────────────────────────────────
if ($action === 'register') {
    $username = trim($body['username'] ?? '');
    $email    = trim($body['email']    ?? '');
    $password =      $body['password'] ?? '';

    if (!$username || !$email || !$password) err('username, email and password are required');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))  err('Invalid email');
    if (strlen($password) < 6) err('Password must be at least 6 characters');

    $hash = password_hash($password, PASSWORD_BCRYPT);

    try {
        $stmt = db()->prepare('INSERT INTO users (username, email, password) VALUES (?,?,?)');
        $stmt->execute([$username, $email, $hash]);
        $userId = (int) db()->lastInsertId();

        // Create default budget row
        db()->prepare('INSERT INTO budgets (user_id) VALUES (?)')->execute([$userId]);

        ok(['token' => createToken($userId), 'user' => ['id' => $userId, 'username' => $username, 'email' => $email]], 201);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] === 1062) err('Username or email already taken', 409);
        err('Registration failed', 500);
    }
}

// ── LOGIN ────────────────────────────────────────
if ($action === 'login') {
    $email    = trim($body['email']    ?? '');
    $password =      $body['password'] ?? '';

    if (!$email || !$password) err('email and password are required');

    $stmt = db()->prepare('SELECT id, username, email, password FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) err('Invalid credentials', 401);

    unset($user['password']);
    ok(['token' => createToken((int)$user['id']), 'user' => $user]);
}

err('Unknown action', 404);
