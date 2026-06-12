<?php
// ══════════════════════════════════════════
//  UBuddy — php/login.php
//  Matches users table in ubuddy_schema.sql
// ══════════════════════════════════════════
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.');
}

$email    = trim($_POST['email']    ?? '');
$password = $_POST['password']      ?? '';
$remember = isset($_POST['remember']);

if (!$email || !$password) {
    respond(false, 'Sila masukkan email dan password.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Format email tidak sah.');
}

// ── Fetch user ──
$stmt = $conn->prepare("
    SELECT id, first_name, last_name, email, matric_no, faculty,
           year_study, password_hash, is_active, avatar_url
    FROM users WHERE email = ?
");
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$user   = $result->fetch_assoc();
$stmt->close();

// ── Verify password ──
if (!$user || !password_verify($password, $user['password_hash'])) {
    respond(false, 'Email atau password salah.');
}

if (!$user['is_active']) {
    respond(false, 'Akaun anda telah digantung. Hubungi admin.');
}

// ── Update last_login ──
$upd = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
$upd->bind_param('i', $user['id']);
$upd->execute();
$upd->close();

// ── Set session ──
$_SESSION['user_id']         = $user['id'];
$_SESSION['user_first_name'] = $user['first_name'];
$_SESSION['user_last_name']  = $user['last_name'];
$_SESSION['user_email']      = $user['email'];
$_SESSION['user_matric']     = $user['matric_no'];
$_SESSION['user_faculty']    = $user['faculty'];

// Remember me cookie (30 days)
if ($remember) {
    $token = bin2hex(random_bytes(32));
    setcookie('remember_token', $token, time() + 2592000, '/', '', false, true);
    $upd2 = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
    $upd2->bind_param('si', $token, $user['id']);
    $upd2->execute();
    $upd2->close();
}

respond(true, 'Log masuk berjaya! Selamat datang, ' . $user['first_name'] . '!', [
    'redirect' => '/ubuddy/index.html',
    'user' => [
        'id'     => $user['id'],
        'name'   => $user['first_name'] . ' ' . $user['last_name'],
        'email'  => $user['email'],
        'matric' => $user['matric_no'],
        'avatar' => $user['avatar_url']
    ]
]);

$conn->close();
?>
