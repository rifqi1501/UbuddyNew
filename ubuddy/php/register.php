<?php
// ══════════════════════════════════════════
//  UBuddy — php/register.php
//  Matches users table in ubuddy_schema.sql
// ══════════════════════════════════════════
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.');
}

// ── Get & sanitize inputs ──
$first_name  = trim($_POST['first_name']  ?? '');
$last_name   = trim($_POST['last_name']   ?? '');
$email       = trim($_POST['email']       ?? '');
$matric_no   = strtoupper(trim($_POST['matric_no'] ?? ''));
$phone       = trim($_POST['phone']       ?? '');
$faculty     = trim($_POST['faculty']     ?? 'OTHER');
$year_study  = (int)($_POST['year_study'] ?? 1);
$password    = $_POST['password']         ?? '';
$confirm     = $_POST['confirm']          ?? '';

// ── Validate ──
if (!$first_name || !$last_name || !$email || !$matric_no || !$phone || !$password) {
    respond(false, 'Sila isi semua ruangan yang wajib.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Format email tidak sah.');
}
if (!str_ends_with($email, '@siswa.uthm.edu.my')) {
    respond(false, 'Gunakan email @siswa.uthm.edu.my anda.');
}
if (!preg_match('/^[A-Z]{2}[0-9]{6}$/', $matric_no)) {
    respond(false, 'Format Matric No tidak sah. Contoh: AB220001');
}
if (strlen($password) < 8) {
    respond(false, 'Password mestilah sekurang-kurangnya 8 aksara.');
}
if ($password !== $confirm) {
    respond(false, 'Password tidak sepadan.');
}

// ── Check duplicate email or matric ──
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR matric_no = ?");
$stmt->bind_param('ss', $email, $matric_no);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    respond(false, 'Email atau Matric No sudah didaftarkan.');
}
$stmt->close();

// ── Insert new user ──
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

$stmt = $conn->prepare("
    INSERT INTO users (first_name, last_name, email, matric_no, phone, password_hash, faculty, year_study)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param('sssssssi',
    $first_name, $last_name, $email, $matric_no,
    $phone, $hash, $faculty, $year_study
);

if ($stmt->execute()) {
    $user_id = $conn->insert_id;

    // Set session
    $_SESSION['user_id']         = $user_id;
    $_SESSION['user_first_name'] = $first_name;
    $_SESSION['user_last_name']  = $last_name;
    $_SESSION['user_email']      = $email;
    $_SESSION['user_matric']     = $matric_no;

    respond(true, 'Akaun berjaya didaftarkan! Selamat datang, ' . $first_name . '!', [
        'redirect' => '/ubuddy/index.html',

        'user' => [
            'id'    => $user_id,
            'name'  => $first_name . ' ' . $last_name,
            'email' => $email
        ]
    ]);
} else {
    respond(false, 'Ralat semasa mendaftar. Sila cuba lagi.');
}

$stmt->close();
$conn->close();
?>
