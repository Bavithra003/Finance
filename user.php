<?php
// ══════════════════════════════════════════════
// user.php  —  Profile & settings
//
//  GET  /user.php         → profile
//  PUT  /user.php         → update currency / theme / username
// ══════════════════════════════════════════════
require 'config.php';

$uid    = authUser();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = db()->prepare('SELECT id, username, email, currency, theme, created_at FROM users WHERE id = ?');
    $stmt->execute([$uid]);
    $user = $stmt->fetch();
    if (!$user) err('User not found', 404);
    ok($user);
}

if ($method === 'PUT') {
    $body   = json_decode(file_get_contents('php://input'), true) ?? [];
    $sets   = []; $params = [];

    if (!empty($body['username'])) { $sets[] = 'username = ?'; $params[] = trim($body['username']); }
    if (!empty($body['currency'])) { $sets[] = 'currency = ?'; $params[] = $body['currency']; }
    if (!empty($body['theme']))    { $sets[] = 'theme = ?';    $params[] = $body['theme']; }

    // Password change
    if (!empty($body['password'])) {
        if (strlen($body['password']) < 6) err('Password too short');
        $sets[]   = 'password = ?';
        $params[] = password_hash($body['password'], PASSWORD_BCRYPT);
    }

    if (!$sets) err('Nothing to update');
    $params[] = $uid;

    try {
        db()->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] === 1062) err('Username already taken', 409);
        err('Update failed', 500);
    }

    ok(['updated' => true]);
}

err('Method not allowed', 405);
