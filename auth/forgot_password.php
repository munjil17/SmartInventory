<?php

require_once "../config.php";

$mail_config_path = __DIR__ . '/../config_mail.php';

if (is_file($mail_config_path)) {
    require_once $mail_config_path;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function include_phpmailer()
{
    $base = __DIR__ . '/PHPMailer/src';

    if (!is_file($base . '/PHPMailer.php')) {
        $base = __DIR__ . '/PHPMailer';
    }

    require_once $base . '/Exception.php';
    require_once $base . '/PHPMailer.php';
    require_once $base . '/SMTP.php';

    return $base;
}

function smtp_configured()
{
    return defined('SMTP_HOST') && SMTP_HOST !== ''
        && defined('SMTP_PORT') && SMTP_PORT !== ''
        && defined('SMTP_USERNAME') && SMTP_USERNAME !== ''
        && defined('SMTP_PASSWORD')
        && defined('SMTP_FROM_EMAIL') && SMTP_FROM_EMAIL !== '';
}

function send_reset_email($email, $name, $reset_link)
{
    if (!smtp_configured()) {
        return false;
    }

    include_phpmailer();

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->Port = SMTP_PORT;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

    $mail->setFrom(SMTP_FROM_EMAIL, defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Smart Inventory');
    $mail->addAddress($email, $name);
    $mail->isHTML(true);
    $mail->Subject = 'Reset your Smart Inventory password';
    $mail->Body = '<p>Hello ' . htmlspecialchars($name) . ',</p><p>Use this link to reset your password:</p><p><a href="' . htmlspecialchars($reset_link) . '">' . htmlspecialchars($reset_link) . '</a></p>';
    $mail->AltBody = "Use this link to reset your password: " . $reset_link;

    $mail->send();

    return true;
}

$message = $_SESSION['forgot_message'] ?? '';
$error = $_SESSION['forgot_error'] ?? '';
unset($_SESSION['forgot_message'], $_SESSION['forgot_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['forgot_error'] = 'Please enter a valid email address.';
        redirect_to('auth/forgot_password.php');
    }

    $stmt = $conn->prepare("SELECT user_id, full_name, user_email FROM users WHERE user_email = ? LIMIT 1");

    if (!$stmt) {
        $_SESSION['forgot_error'] = 'Unable to process reset request right now.';
        redirect_to('auth/forgot_password.php');
    }

    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600);

        $update = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expire = ? WHERE user_id = ?");
        if ($update) {
            $update->bind_param('ssi', $token, $expires, $user['user_id']);
            $update->execute();
            $update->close();

            $reset_link = BASE_URL . 'auth/reset_password.php?token=' . urlencode($token);
            $email_sent = false;

            try {
                $email_sent = send_reset_email($user['user_email'], $user['full_name'], $reset_link);
            } catch (Throwable $e) {
                $email_sent = false;
            }

            if ($email_sent) {
                $_SESSION['forgot_message'] = 'If this email exists, a reset link has been sent.';
            } else {
                $clear = $conn->prepare("UPDATE users SET reset_token = NULL, reset_token_expire = NULL WHERE user_id = ?");
                if ($clear) {
                    $clear->bind_param('i', $user['user_id']);
                    $clear->execute();
                    $clear->close();
                }

                $_SESSION['forgot_error'] = 'Reset email could not be sent. Please contact admin.';
            }
        }
    } else {
        $_SESSION['forgot_message'] = 'If this email exists, a reset link has been sent.';
    }

    $stmt->close();
    redirect_to('auth/forgot_password.php');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Smart Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-7 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h1 class="h4 mb-3">Forgot Password</h1>

                        <?php if ($message): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                        <?php endif; ?>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <form method="POST" action="forgot_password.php">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Send Reset Link</button>
                        </form>

                        <a href="../index.php" class="d-inline-block mt-3">Back to login</a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
