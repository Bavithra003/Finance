<?php
// ══════════════════════════════════════════════
// budget.php
//
//  GET  /budget.php   → get budget for logged-in user
//  POST /budget.php   → create or update budget
// ══════════════════════════════════════════════
require 'config.php';

$uid    = authUser();
$method = $_SERVER['REQUEST_METHOD'];

// ── GET ──────────────────────────────────────────
if ($method === 'GET') {
    $stmt = db()->prepare('SELECT total, savings_target, food, transport, shopping, entertainment FROM budgets WHERE user_id = ?');
    $stmt->execute([$uid]);
    $budget = $stmt->fetch();
    if (!$budget) err('Budget not found', 404);

    // Cast to float
    foreach ($budget as &$v) $v = (float) $v;
    ok($budget);
}

// ── POST (upsert) ────────────────────────────────
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    $total         = (float) ($body['total']          ?? 0);
    $savings       = (float) ($body['savings']        ?? $body['savings_target'] ?? 0);
    $food          = (float) ($body['food']           ?? 0);
    $transport     = (float) ($body['transport']      ?? 0);
    $shopping      = (float) ($body['shopping']       ?? 0);
    $entertainment = (float) ($body['entertainment']  ?? 0);

    $sql = 'INSERT INTO budgets (user_id, total, savings_target, food, transport, shopping, entertainment)
            VALUES (?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
              total = VALUES(total),
              savings_target = VALUES(savings_target),
              food = VALUES(food),
              transport = VALUES(transport),
              shopping = VALUES(shopping),
              entertainment = VALUES(entertainment)';

    db()->prepare($sql)->execute([$uid, $total, $savings, $food, $transport, $shopping, $entertainment]);

    ok(['total' => $total, 'savings_target' => $savings, 'food' => $food,
        'transport' => $transport, 'shopping' => $shopping, 'entertainment' => $entertainment]);
}

err('Method not allowed', 405);
