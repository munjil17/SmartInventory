<?php
$activePage = 'employees';
$pageTitle  = 'Add Employee';
$pageParent = 'Employee Management';
$pageChild  = 'Add Employee';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

$error_message = "";

/* ── Outlet options (id + code + name) ──────────────────────── */
$outlet_options = [];
$out_r = mysqli_query($conn, "SELECT id, outlet_code, outlet_name FROM outlets ORDER BY outlet_name ASC");
if ($out_r) {
    while ($r = mysqli_fetch_assoc($out_r)) {
        $outlet_options[] = $r;
    }
}

/* ── Designations ───────────────────────────────────────────── */
$designations = [
    "Manager", "Inventory Officer", "Sales Staff",
    "Customer Service Executive", "Account Assistant",
    "Security Guard", "Cashier"
];

/* ── Map designation → users.user_role enum ─────────────────── */
function designation_to_role(string $d): string {
    $map = [
        'Manager'                    => 'manager',
        'Cashier'                    => 'cashier',
        'Inventory Officer'          => 'cashier',
        'Sales Staff'                => 'cashier',
        'Customer Service Executive' => 'cashier',
        'Account Assistant'          => 'cashier',
        'Security Guard'             => 'cashier',
    ];
    return $map[$d] ?? 'cashier';
}

/* ── POST handling ──────────────────────────────────────────── */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name        = trim($_POST["full_name"]        ?? "");
    $phone_number     = trim($_POST["phone_number"]     ?? "");
    $email            = trim($_POST["email"]            ?? "");
    $designation      = trim($_POST["designation"]      ?? "");
    $outlet_id_raw    = (int)($_POST["assigned_branch"] ?? 0);   // outlet id from form
    $status           = trim($_POST["status"]           ?? "");
    $salary           = trim($_POST["salary"]           ?? "");
    $address          = trim($_POST["address"]          ?? "");
    $has_login_access = trim($_POST["has_login_access"] ?? "");
    $new_password     = trim($_POST["new_password"]     ?? "");
    $confirm_password = trim($_POST["confirm_password"] ?? "");
    $joining_date     = date("Y-m-d");

    /* ── Resolve outlet from id ─────────────────────────────── */
    $selected_outlet  = null;
    $assigned_branch  = "";                                       // outlet_code stored in employees
    if ($outlet_id_raw > 0) {
        foreach ($outlet_options as $o) {
            if ((int)$o['id'] === $outlet_id_raw) {
                $selected_outlet = $o;
                $assigned_branch = $o['outlet_code'];
                break;
            }
        }
    }

    /* ── Validation ─────────────────────────────────────────── */
    if (
        $full_name === "" || $phone_number === "" || $email === "" ||
        $designation === "" || $outlet_id_raw <= 0 || $status === "" ||
        $salary === "" || $has_login_access === ""
    ) {
        $error_message = "Please fill up all required fields.";
    } elseif (!$selected_outlet) {
        $error_message = "Selected branch is invalid. Please choose from the list.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } elseif (!is_numeric($salary) || (float)$salary < 0) {
        $error_message = "Please enter a valid salary amount.";
    } elseif ($has_login_access === "1") {
        if ($new_password === "") {
            $error_message = "New Password is required when Login Access is enabled.";
        } elseif (strlen($new_password) < 8) {
            $error_message = "Password must be at least 8 characters.";
        } elseif ($new_password !== $confirm_password) {
            $error_message = "New Password and Confirm Password do not match.";
        }
    }

    /* ── Insert + outlet sync ───────────────────────────────── */
    if ($error_message === "") {
        mysqli_begin_transaction($conn);
        try {
            $user_id = null;

            /* ── Create login user if needed ────────────────── */
            if ($has_login_access === "1") {
                $chk = mysqli_prepare($conn, "SELECT user_id FROM users WHERE user_email = ?");
                mysqli_stmt_bind_param($chk, "s", $email);
                mysqli_stmt_execute($chk);
                mysqli_stmt_store_result($chk);
                if (mysqli_stmt_num_rows($chk) > 0) {
                    throw new Exception("This email already exists as a login account.");
                }
                mysqli_stmt_close($chk);

                $role          = designation_to_role($designation);
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

                $ins_user = mysqli_prepare($conn,
                    "INSERT INTO users (full_name, user_email, user_password, user_role) VALUES (?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($ins_user, "ssss", $full_name, $email, $password_hash, $role);
                if (!mysqli_stmt_execute($ins_user)) {
                    throw new Exception("Failed to create login account.");
                }
                $user_id = mysqli_insert_id($conn);
                mysqli_stmt_close($ins_user);
            }

            /* ── Insert employee with temp emp_code ─────────── */
            $tmp_code  = "TMP" . time() . rand(100, 999);
            $login_int = ($has_login_access === "1") ? 1 : 0;

            $ins_emp = mysqli_prepare($conn,
                "INSERT INTO employees
                    (user_id, full_name, phone_number, email, designation,
                     emp_code, assigned_branch, has_login_access, status,
                     salary, address, joining_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($ins_emp, "issssssissss",
                $user_id, $full_name, $phone_number, $email, $designation,
                $tmp_code, $assigned_branch, $login_int, $status,
                $salary, $address, $joining_date
            );
            if (!mysqli_stmt_execute($ins_emp)) {
                throw new Exception("Failed to add employee.");
            }
            $employee_id = mysqli_insert_id($conn);
            mysqli_stmt_close($ins_emp);

            /* ── Build final emp_code ───────────────────────── */
            $prefix     = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $designation), 0, 3));
            $prefix     = str_pad($prefix, 3, "X");
            $num_part   = substr(str_pad((string)$employee_id, 3, "0", STR_PAD_LEFT), -3);
            $final_code = $prefix . $num_part;

            $upd_code = mysqli_prepare($conn, "UPDATE employees SET emp_code = ? WHERE employee_id = ?");
            mysqli_stmt_bind_param($upd_code, "si", $final_code, $employee_id);
            if (!mysqli_stmt_execute($upd_code)) {
                throw new Exception("Failed to set employee code.");
            }
            mysqli_stmt_close($upd_code);

            /* ── Outlet manager sync ────────────────────────── */
            $is_manager = (strtolower($designation) === 'manager');
            $is_active  = (strtolower($status) === 'active');

            if ($is_manager && $is_active) {
                /* Assign this employee as manager of the selected outlet */
                $sync = mysqli_prepare($conn,
                    "UPDATE outlets SET emp_code = ?, manager_name = ? WHERE id = ?"
                );
                mysqli_stmt_bind_param($sync, "ssi", $final_code, $full_name, $outlet_id_raw);
                if (!mysqli_stmt_execute($sync)) {
                    throw new Exception("Failed to update outlet manager assignment.");
                }
                mysqli_stmt_close($sync);
            }

            mysqli_commit($conn);
            header("Location: employee-management.php?success=added");
            exit;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = $e->getMessage();
        }
    }
}

/* ── Preserve POST for form re-display ─────────────────────── */
$post          = $_POST ?? [];
$cur_login     = $post['has_login_access'] ?? '';
$cur_des       = $post['designation']      ?? '';
$cur_status    = $post['status']           ?? '';
$cur_branch_id = (int)($post['assigned_branch'] ?? 0);

$cur_branch_label = 'Select branch';
foreach ($outlet_options as $o) {
    if ((int)$o['id'] === $cur_branch_id) {
        $cur_branch_label = $o['outlet_name'] . ' (' . $o['outlet_code'] . ')';
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Employee – Smart Inventory</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/employee-management.css?v=8">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content employee-page">

            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger alert-message mb-4"><?php echo htmlspecialchars($error_message); ?></div>
            <?php } ?>

            <div class="add-employee-modal">
                <div class="modal-dialog modal-dialog-centered modal-lg" style="max-width:900px; margin:0 auto;">
                    <div class="modal-content">

                        <!-- HEADER – no X button -->
                        <div class="modal-header">
                            <h5 class="modal-title">Add New Employee</h5>
                        </div>

                        <form method="POST" action="" autocomplete="off" id="addEmpForm">
                            <div class="modal-body">
                                <div class="form-grid">

                                    <!-- Full Name -->
                                    <div class="form-group">
                                        <label class="form-label">Employee Full Name <span class="required-star">*</span></label>
                                        <input type="text" name="full_name" class="form-control"
                                               placeholder="Enter full name"
                                               value="<?php echo htmlspecialchars($post['full_name'] ?? ''); ?>" required>
                                    </div>

                                    <!-- Phone -->
                                    <div class="form-group">
                                        <label class="form-label">Phone Number <span class="required-star">*</span></label>
                                        <input type="text" name="phone_number" class="form-control"
                                               placeholder="+880171234XXXX"
                                               value="<?php echo htmlspecialchars($post['phone_number'] ?? ''); ?>" required>
                                    </div>

                                    <!-- Email -->
                                    <div class="form-group">
                                        <label class="form-label">Email <span class="required-star">*</span></label>
                                        <input type="email" name="email" class="form-control"
                                               placeholder="employee@example.com" autocomplete="new-email"
                                               value="<?php echo htmlspecialchars($post['email'] ?? ''); ?>" required>
                                    </div>

                                    <!-- Designation -->
                                    <div class="form-group">
                                        <label class="form-label">Designation <span class="required-star">*</span></label>
                                        <div class="custom-select">
                                            <div class="custom-select-trigger">
                                                <span><?php echo $cur_des !== '' ? htmlspecialchars($cur_des) : 'Select designation'; ?></span>
                                                <i class="bi bi-chevron-down"></i>
                                            </div>
                                            <div class="custom-select-menu">
                                                <?php foreach ($designations as $des) { ?>
                                                <div class="custom-select-option <?php echo ($cur_des === $des) ? 'selected' : ''; ?>"
                                                     data-value="<?php echo htmlspecialchars($des); ?>">
                                                    <?php echo htmlspecialchars($des); ?>
                                                </div>
                                                <?php } ?>
                                            </div>
                                            <input type="hidden" name="designation" value="<?php echo htmlspecialchars($cur_des); ?>">
                                        </div>
                                    </div>

                                    <!-- Assigned Branch – value = outlet id -->
                                    <div class="form-group">
                                        <label class="form-label">Assigned Branch <span class="required-star">*</span></label>
                                        <div class="custom-select">
                                            <div class="custom-select-trigger">
                                                <span><?php echo htmlspecialchars($cur_branch_label); ?></span>
                                                <i class="bi bi-chevron-down"></i>
                                            </div>
                                            <div class="custom-select-menu">
                                                <?php foreach ($outlet_options as $o) {
                                                    $sel = ((int)$o['id'] === $cur_branch_id) ? 'selected' : '';
                                                    $lbl = $o['outlet_name'] . ' (' . $o['outlet_code'] . ')';
                                                ?>
                                                <div class="custom-select-option <?php echo $sel; ?>"
                                                     data-value="<?php echo (int)$o['id']; ?>">
                                                    <?php echo htmlspecialchars($lbl); ?>
                                                </div>
                                                <?php } ?>
                                            </div>
                                            <input type="hidden" name="assigned_branch" value="<?php echo $cur_branch_id > 0 ? $cur_branch_id : ''; ?>">
                                        </div>
                                    </div>

                                    <!-- Status -->
                                    <div class="form-group">
                                        <label class="form-label">Status <span class="required-star">*</span></label>
                                        <div class="custom-select">
                                            <div class="custom-select-trigger">
                                                <span><?php echo $cur_status !== '' ? ucfirst(htmlspecialchars($cur_status)) : 'Select status'; ?></span>
                                                <i class="bi bi-chevron-down"></i>
                                            </div>
                                            <div class="custom-select-menu">
                                                <div class="custom-select-option <?php echo ($cur_status === 'active') ? 'selected' : ''; ?>" data-value="active">Active</div>
                                                <div class="custom-select-option <?php echo ($cur_status === 'inactive') ? 'selected' : ''; ?>" data-value="inactive">Inactive</div>
                                            </div>
                                            <input type="hidden" name="status" value="<?php echo htmlspecialchars($cur_status); ?>">
                                        </div>
                                    </div>

                                    <!-- Salary -->
                                    <div class="form-group">
                                        <label class="form-label">Salary <span class="required-star">*</span></label>
                                        <input type="number" name="salary" class="form-control" min="0" step="0.01"
                                               placeholder="Enter salary amount"
                                               value="<?php echo htmlspecialchars($post['salary'] ?? ''); ?>" required>
                                    </div>

                                    <!-- Has Login Access -->
                                    <div class="form-group">
                                        <label class="form-label">Has Login Access <span class="required-star">*</span></label>
                                        <div class="custom-select">
                                            <div class="custom-select-trigger">
                                                <span><?php
                                                    if ($cur_login === '1')     echo 'Yes';
                                                    elseif ($cur_login === '0') echo 'No';
                                                    else                        echo 'Select option';
                                                ?></span>
                                                <i class="bi bi-chevron-down"></i>
                                            </div>
                                            <div class="custom-select-menu">
                                                <div class="custom-select-option <?php echo ($cur_login === '1') ? 'selected' : ''; ?>" data-value="1">Yes</div>
                                                <div class="custom-select-option <?php echo ($cur_login === '0') ? 'selected' : ''; ?>" data-value="0">No</div>
                                            </div>
                                            <input type="hidden" name="has_login_access" id="hasLoginAccessInput"
                                                   value="<?php echo htmlspecialchars($cur_login); ?>">
                                        </div>
                                    </div>

                                    <!-- New Password – hidden by default, shown when login = Yes -->
                                    <div class="form-group" id="newPasswordWrap"
                                         <?php echo ($cur_login !== '1') ? 'style="display:none;"' : ''; ?>>
                                        <label class="form-label">New Password <span class="required-star">*</span></label>
                                        <div class="password-input-wrap">
                                            <input type="password" name="new_password" id="newPassword"
                                                   class="form-control" placeholder="Minimum 8 characters"
                                                   autocomplete="new-password"
                                                   <?php echo ($cur_login === '1') ? 'required' : ''; ?>>
                                            <button type="button" class="pw-eye-btn" tabindex="-1"
                                                    onclick="togglePwEye('newPassword', this)">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Confirm Password – hidden by default -->
                                    <div class="form-group" id="confirmPasswordWrap"
                                         <?php echo ($cur_login !== '1') ? 'style="display:none;"' : ''; ?>>
                                        <label class="form-label">Confirm Password <span class="required-star">*</span></label>
                                        <div class="password-input-wrap">
                                            <input type="password" name="confirm_password" id="confirmPassword"
                                                   class="form-control" placeholder="Re-enter password"
                                                   autocomplete="new-password"
                                                   <?php echo ($cur_login === '1') ? 'required' : ''; ?>>
                                            <button type="button" class="pw-eye-btn" tabindex="-1"
                                                    onclick="togglePwEye('confirmPassword', this)">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Address -->
                                    <div class="form-group full-width">
                                        <label class="form-label">Address</label>
                                        <textarea name="address" class="form-control"
                                                  placeholder="Enter full address"><?php echo htmlspecialchars($post['address'] ?? ''); ?></textarea>
                                    </div>

                                </div><!-- /.form-grid -->
                            </div><!-- /.modal-body -->

                            <div class="modal-footer">
                                <a href="employee-management.php" class="btn btn-cancel">Cancel</a>
                                <button type="submit" class="btn btn-save">Save Employee</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="../../../js/admin/sidebar.js"></script>
<script>
/* =========================================================
   CUSTOM SELECT
========================================================= */
document.addEventListener('click', function(e) {
    document.querySelectorAll('.custom-select').forEach(function(cs) {
        if (!cs.contains(e.target)) cs.classList.remove('open');
    });
});

document.querySelectorAll('.custom-select-trigger').forEach(function(trigger) {
    trigger.addEventListener('click', function() {
        var parent  = this.closest('.custom-select');
        var wasOpen = parent.classList.contains('open');
        document.querySelectorAll('.custom-select').forEach(function(cs) { cs.classList.remove('open'); });
        if (!wasOpen) parent.classList.add('open');
    });
});

document.querySelectorAll('.custom-select-option').forEach(function(opt) {
    opt.addEventListener('click', function() {
        var cs     = this.closest('.custom-select');
        var span   = cs.querySelector('.custom-select-trigger span');
        var hidden = cs.querySelector('input[type="hidden"]');

        cs.querySelectorAll('.custom-select-option').forEach(function(o) { o.classList.remove('selected'); });
        this.classList.add('selected');

        hidden.value     = this.getAttribute('data-value');
        span.textContent = this.textContent.trim();
        cs.classList.remove('open');

        /* Toggle password fields when Login Access changes */
        if (hidden.id === 'hasLoginAccessInput') {
            togglePasswordFields(hidden.value === '1');
        }
    });
});

/* =========================================================
   PASSWORD FIELD SHOW / HIDE
========================================================= */
function togglePasswordFields(show) {
    var npWrap = document.getElementById('newPasswordWrap');
    var cpWrap = document.getElementById('confirmPasswordWrap');
    var np     = document.getElementById('newPassword');
    var cp     = document.getElementById('confirmPassword');

    if (show) {
        npWrap.style.display = '';
        cpWrap.style.display = '';
        np.setAttribute('required', 'required');
        cp.setAttribute('required', 'required');
    } else {
        npWrap.style.display = 'none';
        cpWrap.style.display = 'none';
        np.removeAttribute('required');
        cp.removeAttribute('required');
        np.value = '';
        cp.value = '';
    }
}

/* =========================================================
   PASSWORD EYE TOGGLE  (Add Employee only)
========================================================= */
function togglePwEye(inputId, btn) {
    var inp  = document.getElementById(inputId);
    var icon = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type       = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        inp.type       = 'password';
        icon.className = 'bi bi-eye';
    }
}

/* =========================================================
   AUTO-HIDE ALERT
========================================================= */
setTimeout(function() {
    var box = document.querySelector('.alert-message');
    if (box) {
        box.style.transition = 'opacity 0.3s ease';
        box.style.opacity    = '0';
        setTimeout(function() { box.remove(); }, 300);
    }
}, 5000);
</script>

</body>
</html>