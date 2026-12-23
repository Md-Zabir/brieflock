<?php
// Database settings (XAMPP defaults)
$DB = ['host' => 'localhost', 'user' => 'root', 'pass' => '', 'name' => 'brieflock'];

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($DB['host'], $DB['user'], $DB['pass'], $DB['name']);
$conn->set_charset('utf8mb4');

// Run a prepared statement; all values are bound, never concatenated
function q($sql, $params = []) {
    global $conn;
    $st = $conn->prepare($sql);
    if ($params) $st->bind_param(str_repeat('s', count($params)), ...$params);
    $st->execute();
    return $st;
}
function rows($sql, $p = []) { return q($sql, $p)->get_result()->fetch_all(MYSQLI_ASSOC); }
function row($sql, $p = [])  { return q($sql, $p)->get_result()->fetch_assoc(); }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function post($k) { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function go($url) { header("Location: $url"); exit; }
function flash($msg, $type = 'success') { $_SESSION['flash'] = [$type, $msg]; }
function when($d) { return date('j M Y, g:i a', strtotime($d)); }

// CSRF protection for every form
function csrf() {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], post('csrf')))) {
    http_response_code(403);
    exit('Your form expired. Go back, refresh the page and try again.');
}

// Log in / role restriction
function require_login($role = null) {
    $u = $_SESSION['user'] ?? null;
    if (!$u) go('index.php');
    if ($role && $u['role'] !== $role) { http_response_code(403); exit('Access denied.'); }
    return $u;
}
function home($u) { return $u['role'] === 'lecturer' ? 'lecturer.php' : 'student.php'; }

function page_start($title) {
    $u = $_SESSION['user'] ?? null;
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>' . e($title) . ' | BriefLock</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet"></head><body>
<nav class="topbar"><div class="container d-flex justify-content-between align-items-center">
<a class="brand" href="index.php">BriefLock</a>';
    if ($u) echo '<div class="d-flex align-items-center gap-3"><span>' . e($u['name']) . ' (' . e($u['role']) . ')</span>
<form method="post" action="logout.php">' . csrf() . '<button class="btn btn-sm btn-outline-light">Log out</button></form></div>';
    echo '</div></nav><main class="container py-4">';
    if (isset($_SESSION['flash'])) {
        [$type, $msg] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . $type . '">' . e($msg) . '</div>';
    }
}
function page_end() { echo '</main><script src="assets/app.js"></script></body></html>'; }
