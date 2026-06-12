<?php
// ══════════════════════════════════════════
//  UBuddy — php/session_check.php
//  Called by JS on page load to check login
//  Returns user info if logged in
// ══════════════════════════════════════════
require_once 'config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    // Check remember_me cookie
    if (!empty($_COOKIE['remember_token'])) {
        $token = $_COOKIE['remember_token'];
        $stmt  = $conn->prepare("SELECT id, first_name, last_name, email, matric_no, faculty FROM users WHERE remember_token = ? AND is_active = 1");
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user) {
            $_SESSION['user_id']         = $user['id'];
            $_SESSION['user_first_name'] = $user['first_name'];
            $_SESSION['user_last_name']  = $user['last_name'];
            $_SESSION['user_email']      = $user['email'];
            $_SESSION['user_matric']     = $user['matric_no'];
            $_SESSION['user_faculty']    = $user['faculty'];

            echo json_encode(['logged_in' => true, 'user' => [
                'id'     => $user['id'],
                'name'   => $user['first_name'] . ' ' . $user['last_name'],
                'email'  => $user['email'],
                'matric' => $user['matric_no']
            ]]);
            exit;
        }
    }
    echo json_encode(['logged_in' => false]);
    exit;
}

echo json_encode([
    'logged_in' => true,
    'user' => [
        'id'     => $_SESSION['user_id'],
        'name'   => $_SESSION['user_first_name'] . ' ' . $_SESSION['user_last_name'],
        'email'  => $_SESSION['user_email'],
        'matric' => $_SESSION['user_matric']
    ]
]);

$conn->close();
?>
