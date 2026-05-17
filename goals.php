<?php
// ══════════════════════════════════════════════
// goals.php  —  Savings goals CRUD
//
//  GET    /goals.php
//  POST   /goals.php              → create
//  PUT    /goals.php?id={id}      → update (including saved amount)
//  DELETE /goals.php?id={id}
// ══════════════════════════════════════════════
require 'config.php';

$uid    = authUser();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    $stmt = db()->prepare('SELECT id, name, target, saved, deadline, created_at FROM goals WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([$uid]);
    $goals = $stmt->fetchAll();
    foreach ($goals as &$g) {
        $g['target'] = (float) $g['target'];
        $g['saved']  = (float) $g['saved'];
    }
    ok($goals);
}

if ($method === 'POST') {
    $body   = json_decode(file_get_contents('php://input'), true) ?? [];
    $name   = trim($body['name']   ?? '');
    $target = (float)($body['target'] ?? 0);
    $saved  = (float)($body['saved']  ?? 0);
    $dl     = $body['deadline'] ?? null;

    if (!$name)     err('name is required');
    if ($target <= 0) err('target must be positive');

    $stmt = db()->prepare('INSERT INTO goals (user_id, name, target, saved, deadline) VALUES (?,?,?,?,?)');
    $stmt->execute([$uid, $name, $target, $saved, $dl]);
    $newId = (int) db()->lastInsertId();

    ok(['id' => $newId, 'name' => $name, 'target' => $target, 'saved' => $saved, 'deadline' => $dl], 201);
}

if ($method === 'PUT') {
    if (!$id) err('id is required');
    $chk = db()->prepare('SELECT id FROM goals WHERE id = ? AND user_id = ?');
    $chk->execute([$id, $uid]);
    if (!$chk->fetch()) err('Goal not found', 404);

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $sets = []; $params = [];
    foreach (['name','target','saved','deadline'] as $f) {
        if (array_key_exists($f, $body)) { $sets[] = "$f = ?"; $params[] = $body[$f]; }
    }
    if (!$sets) err('Nothing to update');
    $params[] = $id;
    db()->prepare('UPDATE goals SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
    ok(['updated' => $id]);
}

if ($method === 'DELETE') {
    if (!$id) err('id is required');
    $stmt = db()->prepare('DELETE FROM goals WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $uid]);
    if ($stmt->rowCount() === 0) err('Goal not found', 404);
    ok(['deleted' => $id]);
}

err('Method not allowed', 405);
