<?php
// ══════════════════════════════════════════════
// config.php  —  DB credentials & shared helpers
// ══════════════════════════════════════════════

define('DB_HOST', 'localhost');
define('DB_NAME', 'financeai');
define('DB_USER', 'root');          // ← change in production
define('DB_PASS', '');              // ← change in production
define('DB_CHARSET', 'utf8mb4');

// CORS – allow your front-end origin
header('Access-Control-Allow-Origin: *');           // tighten to your domain in prod
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ── PDO connection (singleton) ──────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// ── Response helpers ────────────────────────────
function ok(mixed $data = null, int $code = 200): void {
    http_response_code($code);
    echo json_encode(['success' => true,  'data' => $data]);
    exit;
}

function err(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}

// ── Simple JWT-like token (HMAC-SHA256) ─────────
define('JWT_SECRET', 'CHANGE_THIS_SECRET_KEY_IN_PRODUCTION');

function createToken(int $userId): string {
    $header  = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = base64_encode(json_encode(['uid' => $userId, 'exp' => time() + 86400 * 7]));
    $sig     = base64_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
    return "$header.$payload.$sig";
}

function verifyToken(string $token): int {
    [$header, $payload, $sig] = explode('.', $token) + [null, null, null];
    if (!$header || !$payload || !$sig) err('Invalid token', 401);
    $expected = base64_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
    if (!hash_equals($expected, $sig)) err('Invalid token signature', 401);
    $data = json_decode(base64_decode($payload), true);
    if (!$data || $data['exp'] < time()) err('Token expired', 401);
    return (int) $data['uid'];
}

function authUser(): int {
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) err('No token provided', 401);
    return verifyToken(trim($m[1]));
}
