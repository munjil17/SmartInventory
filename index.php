<?php
require_once 'config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Smart Inventory Login</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="css/login.css">
</head>

<body>

<div class="login-wrapper">

  <section class="left-panel">

    <div class="brand-box">
      <div class="logo-icon">
        <i class="bi bi-stars"></i>
      </div>

      <div>
        <h1>Smart Inventory</h1>
        <p>& Billing System</p>
      </div>
    </div>

    <p class="intro-text">
      Select your role below to configure the login panel.
    </p>

    <div class="role-card active" data-role="admin">
      <div class="role-icon cyan">
        <i class="bi bi-person"></i>
      </div>

      <div class="role-info">
        <h3>
          Admin
          <span>Full Access</span>
        </h3>
        <p>Manages all outlets, employees, suppliers, stock, and overall dashboard data.</p>
      </div>

      <i class="bi bi-check-circle check-icon"></i>
    </div>

    <div class="role-card" data-role="manager">
      <div class="role-icon blue">
        <i class="bi bi-person"></i>
      </div>

      <div class="role-info">
        <h3>
          Branch Manager
          <span>Branch Access</span>
        </h3>
        <p>Manages only assigned branch stock and branch-level operations.</p>
      </div>

      <i class="bi bi-check-circle check-icon"></i>
    </div>

    <div class="role-card" data-role="cashier">
      <div class="role-icon orange">
        <i class="bi bi-person"></i>
      </div>

      <div class="role-info">
        <h3>
          Cashier
          <span>Limited Access</span>
        </h3>
        <p>Checks stock availability and handles billing-related tasks.</p>
      </div>

      <i class="bi bi-check-circle check-icon"></i>
    </div>

    <p class="helper-text">
      Click a role card to continue.
    </p>

  </section>

  <section class="right-panel">

    <div class="login-card" id="loginCard">

      <div class="role-badge" id="roleBadge">
        <span></span>
        Signing in as Admin
      </div>

      <h2 id="loginTitle">Admin Login</h2>

      <p id="loginSubtitle">
        Access the admin panel
      </p>

      <form action="auth/login_process.php" method="POST" id="loginForm" autocomplete="off">

        <input
          type="hidden"
          name="selected_role"
          id="roleInput"
          value="<?php echo isset($_SESSION['selected_role']) ? htmlspecialchars($_SESSION['selected_role']) : 'admin'; ?>"
        >

        <label for="emailInput">Email</label>

        <div class="input-group-custom <?php echo isset($_SESSION['email_error']) ? 'error' : ''; ?>">
          <i class="bi bi-person"></i>

          <input
            type="email"
            name="email"
            id="emailInput"
            placeholder="Enter your email"
            autocomplete="new-email"
            required
          >
        </div>

        <?php if (isset($_SESSION['email_error'])): ?>
          <small class="field-error">
            <i class="bi bi-exclamation-circle"></i>
            <?php
              echo $_SESSION['email_error'];
              unset($_SESSION['email_error']);
            ?>
          </small>
        <?php endif; ?>

        <label for="passwordInput">Password</label>

        <div class="input-group-custom <?php echo isset($_SESSION['password_error']) ? 'error' : ''; ?>">
          <i class="bi bi-lock"></i>

          <input
            type="password"
            name="password"
            id="passwordInput"
            placeholder="Enter your password"
            autocomplete="new-password"
            required
          >

          <i class="bi bi-eye toggle-password" id="togglePassword"></i>
        </div>

        <?php if (isset($_SESSION['password_error'])): ?>
          <small class="field-error">
            <i class="bi bi-exclamation-circle"></i>
            <?php
              echo $_SESSION['password_error'];
              unset($_SESSION['password_error']);
            ?>
          </small>
        <?php endif; ?>

        <div class="form-options">
          <label>
            <input type="checkbox" name="remember_me" id="rememberEmail" value="1">
            Remember me
          </label>

        <a href="auth/forgot_password.php">Forgot Password?</a>
        </div>

        <button type="submit" class="login-btn" id="loginBtn">
          Sign In as Admin
        </button>

      </form>

    </div>

  </section>

</div>

<script src="js/login.js?v=10"></script>

</body>
</html>
