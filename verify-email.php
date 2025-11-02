<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$role = $_GET['role'] ?? 'donor';
$email = $_GET['email'] ?? '';
$token = $_GET['token'] ?? '';
$message = '';
$success = false;

if ($email && $token && $role) {
    $table = $role . '_users';
    $user = getRow("SELECT id, email_verified, TRIM(email) as trimmed_email FROM $table WHERE TRIM(email) = ?", [trim($email)]);
    
error_log('DEBUG: $email=' . $email . ' $trimmed_email=' . ($user['trimmed_email'] ?? 'NONE'));
    // Debug output
    error_log('VERIFY-EMAIL: Checking email=' . $email . ' in table=' . $table . ' result=' . print_r($user, true));
    if ($user && !$user['email_verified']) {
        $ver = getRow("SELECT id, expires_at, consumed_at FROM email_verifications WHERE user_id = ? AND role = ? AND token = ? ORDER BY id DESC LIMIT 1", [ $user['id'], $role, $token ]);
        if ($ver && !$ver['consumed_at'] && strtotime($ver['expires_at']) > time()) {
            // Mark as verified
            executeQuery("UPDATE $table SET email_verified = 1 WHERE id = ?", [$user['id']]);
            executeQuery("UPDATE email_verifications SET consumed_at = NOW() WHERE id = ?", [$ver['id']]);
            $success = true;
            $message = 'Your email has been successfully verified. You may now log in.';
        } elseif ($ver && $ver['consumed_at']) {
            $message = 'This verification link has already been used.';
        } else {
            $message = 'This verification link is invalid or has expired.';
        }
    } elseif ($user && $user['email_verified']) {
        $success = true;
        $message = 'Your email is already verified. You may log in.';
    } else {
        $message = 'Account not found.';
    }
} else {
    $message = 'Invalid verification link.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style> body{background:#f8f9fa} .container{max-width:600px;margin:80px auto} </style>
</head>
<body>
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="mb-3">Email Verification</h3>
                <div class="alert alert-danger"> <?php echo htmlspecialchars($message); ?> </div>
                <?php if ($success): ?>
                    <a href="login.php?role=<?php echo htmlspecialchars($role); ?>" class="btn btn-danger">Go to Login</a>
                <?php endif; ?>
        </div>
    </div>
</body>
</html>

