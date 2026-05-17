<?php
// ══════════════════════════════════════════════
// transactions.php  —  Full CRUD
//
//  GET    /transactions.php              → list (with filters)
//  POST   /transactions.php              → create
//  PUT    /transactions.php?id={id}      → update
//  DELETE /transactions.php?id={id}      → delete
// ══════════════════════════════════════════════
require 'config.php';

$uid    = authUser();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

// ── LIST ─────────────────────────────────────────
if ($method === 'GET') {
    $where  = ['t.user_id = ?'];
    $params = [$uid];

    // Optional filters
    if (!empty($_GET['type'])) {
        $where[]  = 't.type = ?';
        $params[] = $_GET['type'];
    }
    if (!empty($_GET['category'])) {
        $where[]  = 't.category = ?';
        $params[] = $_GET['category'];
    }
    if (!empty($_GET['from'])) {
        $where[]  = 't.tx_date >= ?';
        $params[] = $_GET['from'];
    }
    if (!empty($_GET['to'])) {
        $where[]  = 't.tx_date <= ?';
        $params[] = $_GET['to'];
    }
    if (!empty($_GET['search'])) {
        $where[]  = 't.description LIKE ?';
        $params[] = '%' . $_GET['search'] . '%';
    }

    $limit  = min((int)($_GET['limit']  ?? 500), 1000);
    $offset = (int)($_GET['offset'] ?? 0);

    $sql = 'SELECT t.id, t.type, t.description, t.amount, t.category,
                   t.tx_date AS date, t.note, t.created_at
            FROM transactions t
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY t.tx_date DESC, t.id DESC
            LIMIT ? OFFSET ?';

    $params[] = $limit;
    $params[] = $offset;

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Cast types
    foreach ($rows as &$r) {
        $r['amount'] = (float) $r['amount'];
    }

    // Summary totals for the same filter set (without limit/offset)
    $sumSql = 'SELECT
                 COALESCE(SUM(CASE WHEN type="income"  THEN amount ELSE 0 END),0) AS total_income,
                 COALESCE(SUM(CASE WHEN type="expense" THEN amount ELSE 0 END),0) AS total_expense,
                 COUNT(*) AS total_count
               FROM transactions
               WHERE ' . implode(' AND ', array_slice($where, 0)) . '';

    $sumStmt = db()->prepare($sumSql);
    $sumStmt->execute(array_slice($params, 0, count($params) - 2)); // remove limit/offset
    $summary = $sumStmt->fetch();

    ok([
        'transactions' => $rows,
        'summary'      => [
            'income'  => (float) $summary['total_income'],
            'expense' => (float) $summary['total_expense'],
            'balance' => (float) ($summary['total_income'] - $summary['total_expense']),
            'count'   => (int)   $summary['total_count'],
        ],
    ]);
}

// ── CREATE ───────────────────────────────────────
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    ['type' => $type, 'description' => $desc, 'amount' => $amount, 'category' => $cat, 'date' => $date]
        = array_merge(['type'=>'','description'=>'','amount'=>0,'category'=>'','date'=>''], $body);

    if (!in_array($type, ['income','expense'])) err('type must be income or expense');
    if (!$desc)  err('description is required');
    if ($amount <= 0) err('amount must be positive');
    if (!$cat)   err('category is required');
    if (!$date)  err('date is required');

    $note = $body['note'] ?? '';

    $stmt = db()->prepare(
        'INSERT INTO transactions (user_id, type, description, amount, category, tx_date, note)
         VALUES (?,?,?,?,?,?,?)'
    );
    $stmt->execute([$uid, $type, $desc, $amount, $cat, $date, $note]);
    $newId = (int) db()->lastInsertId();

    ok(['id' => $newId, 'type' => $type, 'description' => $desc,
        'amount' => (float)$amount, 'category' => $cat, 'date' => $date, 'note' => $note], 201);
}

// ── UPDATE ───────────────────────────────────────
if ($method === 'PUT') {
    if (!$id) err('id is required');

    // Verify ownership
    $chk = db()->prepare('SELECT id FROM transactions WHERE id = ? AND user_id = ?');
    $chk->execute([$id, $uid]);
    if (!$chk->fetch()) err('Transaction not found', 404);

    $body   = json_decode(file_get_contents('php://input'), true) ?? [];
    $fields = []; $params = [];

    $allowed = ['type','description','amount','category','tx_date','note'];
    foreach ($allowed as $f) {
        $key = $f === 'tx_date' ? 'date' : $f;
        if (array_key_exists($key, $body)) {
            $fields[] = "$f = ?";
            $params[] = $body[$key];
        }
    }
    if (!$fields) err('Nothing to update');
    $params[] = $id;

    db()->prepare('UPDATE transactions SET ' . implode(', ', $fields) . ' WHERE id = ?')
        ->execute($params);

    ok(['updated' => $id]);
}

// ── DELETE ───────────────────────────────────────
if ($method === 'DELETE') {
    if (!$id) err('id is required');

    $stmt = db()->prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $uid]);
    if ($stmt->rowCount() === 0) err('Transaction not found', 404);

    ok(['deleted' => $id]);
}

err('Method not allowed', 405);
