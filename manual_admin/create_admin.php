<?php
// Delete this folder after creating the required admin account.

require_once __DIR__ . '/../config.php';

$allowed_local_ips = ['127.0.0.1', '::1'];
$remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';

if (!in_array($remote_addr, $allowed_local_ips, true)) {
    http_response_code(403);
    exit('Access denied.');
}

$success_message = '';
$error_message = '';
$full_name = '';
$admin_email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $admin_email = trim($_POST['admin_email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $admin_email === '' || $password === '' || $confirm_password === '') {
        $error_message = 'All fields are required.';
    } elseif (!filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error_message = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error_message = 'Password and confirm password must match.';
    } else {
        $check_stmt = $conn->prepare('SELECT user_id FROM users WHERE user_email = ? LIMIT 1');

        if (!$check_stmt) {
            $error_message = 'Unable to validate email right now.';
        } else {
            $check_stmt->bind_param('s', $admin_email);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows > 0) {
                $error_message = 'This email already exists.';
            }

            $check_stmt->close();
        }

        if ($error_message === '') {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $admin_role = 'admin';
            $insert_stmt = $conn->prepare(
                'INSERT INTO users (full_name, user_email, user_password, user_role)
                 VALUES (?, ?, ?, ?)'
            );

            if (!$insert_stmt) {
                $error_message = 'Unable to create admin right now.';
            } else {
                $insert_stmt->bind_param('ssss', $full_name, $admin_email, $hashed_password, $admin_role);

                if ($insert_stmt->execute()) {
                    $success_message = 'Admin user created successfully.';
                    $full_name = '';
                    $admin_email = '';
                } else {
                    $error_message = 'Admin user could not be created.';
                }

                $insert_stmt->close();
            }
        }
    }
}

$admins = [];
$admin_stmt = $conn->prepare(
    "SELECT user_id, full_name, user_email, user_role, created_at
     FROM users
     WHERE user_role = 'admin'
     ORDER BY user_id DESC"
);

if ($admin_stmt) {
    $admin_stmt->execute();
    $admin_result = $admin_stmt->get_result();

    while ($row = $admin_result->fetch_assoc()) {
        $admins[] = $row;
    }

    $admin_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin - Smart Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .password-wrapper {
            position: relative;
        }

        .password-wrapper .form-control {
            padding-right: 52px;
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 8px;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: #6b7280;
            cursor: pointer;
            font-size: 1.15rem;
            line-height: 1;
        }

        .password-toggle:hover,
        .password-toggle:focus {
            color: #374151;
            background: #f3f4f6;
            outline: none;
        }
    </style>
</head>
<body class="bg-light">
    <main class="container py-4 py-md-5">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10">
                <div class="d-flex flex-column flex-sm-row justify-content-between gap-3 align-items-sm-center mb-4">
                    <div>
                        <h1 class="h3 mb-1">Create Admin Account</h1>
                      
                    </div>
                    <a href="<?php echo BASE_URL; ?>index.php" class="btn btn-outline-secondary">Back to Login</a>
                </div>

                <?php if ($success_message): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>

                <div class="card shadow-sm mb-4">
                    <div class="card-body p-4">
                        <form method="POST" action="create_admin.php" novalidate>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="full_name" class="form-label">Full Name</label>
                                    <input
                                        type="text"
                                        class="form-control"
                                        id="full_name"
                                        name="full_name"
                                        value="<?php echo htmlspecialchars($full_name); ?>"
                                        required
                                    >
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="admin_email" class="form-label">Admin Email</label>
                                    <input
                                        type="email"
                                        class="form-control"
                                        id="admin_email"
                                        name="admin_email"
                                        value="<?php echo htmlspecialchars($admin_email); ?>"
                                        required
                                    >
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="password-wrapper">
                                        <input type="password" class="form-control" id="password" name="password" minlength="6" required>
                                        <button type="button" class="password-toggle" data-target="password" aria-label="Show password">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="confirm_password" class="form-label">Confirm Password</label>
                                    <div class="password-wrapper">
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" required>
                                        <button type="button" class="password-toggle" data-target="confirm_password" aria-label="Show confirm password">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">Create Admin</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">Existing Admin Users</h2>

                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">User ID</th>
                                        <th scope="col">Full Name</th>
                                        <th scope="col">Email</th>
                                        <th scope="col">Role</th>
                                        <th scope="col">Created At</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($admins): ?>
                                        <?php foreach ($admins as $admin): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($admin['user_id']); ?></td>
                                                <td><?php echo htmlspecialchars($admin['full_name']); ?></td>
                                                <td><?php echo htmlspecialchars($admin['user_email']); ?></td>
                                                <td><?php echo htmlspecialchars($admin['user_role']); ?></td>
                                                <td><?php echo htmlspecialchars($admin['created_at'] ?? ''); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No admin users found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script>
        document.querySelectorAll(".password-toggle").forEach(function (button) {
            button.addEventListener("click", function () {
                const targetId = this.getAttribute("data-target");
                const input = document.getElementById(targetId);
                const icon = this.querySelector("i");

                if (!input || !icon) return;

                if (input.type === "password") {
                    input.type = "text";
                    icon.classList.remove("bi-eye");
                    icon.classList.add("bi-eye-slash");
                    this.setAttribute("aria-label", "Hide password");
                } else {
                    input.type = "password";
                    icon.classList.remove("bi-eye-slash");
                    icon.classList.add("bi-eye");
                    this.setAttribute("aria-label", "Show password");
                }
            });
        });
    </script>
</body>
</html>
