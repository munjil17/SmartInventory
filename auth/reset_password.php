<?php

require_once "../config.php";

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$message = '';
$token_valid = false;
$user_id = null;

if ($token !== '') {
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE reset_token = ? AND reset_token_expire > NOW() LIMIT 1");

    if ($stmt) {
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $token_valid = true;
            $user = $result->fetch_assoc();
            $user_id = (int) $user['user_id'];
        }

        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!$token_valid) {
        $error = 'Invalid or expired reset link.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE users
                                  SET user_password = ?, reset_token = NULL, reset_token_expire = NULL
                                  WHERE user_id = ?");

        if ($update) {
            $update->bind_param('si', $hashed_password, $user_id);
            $update->execute();
            $update->close();
            $message = 'Password reset successful. You can now log in.';
            $token_valid = false;
        } else {
            $error = 'Unable to reset password right now.';
        }
    }
} elseif ($token === '' || !$token_valid) {
    $error = 'Invalid or expired reset link.';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Smart Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-7 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h1 class="h4 mb-3">Reset Password</h1>

                        <?php if ($message): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                            <a href="../index.php" class="btn btn-primary w-100">Back to Login</a>
                        <?php else: ?>
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                            <?php endif; ?>

                            <?php if ($token_valid): ?>
                                <form method="POST" action="reset_password.php">
                                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                                    <div class="mb-3">
                                        <label for="password" class="form-label">New Password</label>
                                        <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">Confirm Password</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">Update Password</button>
                                </form>
                            <?php endif; ?>

                            <a href="../index.php" class="d-inline-block mt-3">Back to login</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
