<?php
$activePage = 'employees';
$pageTitle  = 'Update Employee';
$pageParent = 'Employee Management';
$pageChild  = 'Update Employee';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

$error_message = "";

$employee_id = (int)($_GET["id"] ?? 0);
if ($employee_id <= 0) {
    header("Location: employee-management.php?error=not_found");
    exit;
}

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

/* ── Load existing employee ─────────────────────────────────── */
$emp_stmt = mysqli_prepare($conn, "SELECT * FROM employees WHERE employee_id = ?");
mysqli_stmt_bind_param($emp_stmt, "i", $employee_id);
mysqli_stmt_execute($emp_stmt);
$employee = mysqli_fetch_assoc(mysqli_stmt_get_result($emp_stmt));
mysqli_stmt_close($emp_stmt);

if (!$employee) {
    header("Location: employee-management.php?error=not_found");
    exit;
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
    /* PASSWORD & HAS_LOGIN_ACCESS: intentionally never read from POST */

    /* ── Resolve outlet from id ─────────────────────────────── */
    $selected_outlet = null;
    $assigned_branch = "";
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
        $salary === ""
    ) {
        $error_message = "Please fill up all required fields.";
    } elseif (!$selected_outlet) {
        $error_message = "Selected branch is invalid. Please choose from the list.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } elseif (!is_numeric($salary) || (float)$salary < 0) {
        $error_message = "Please enter a valid salary amount.";
    }

    /* ── Update + outlet sync ───────────────────────────────── */
    if ($error_message === "") {
        mysqli_begin_transaction($conn);
        try {
            $user_id   = $employee["user_id"];
            /* Preserve existing login access – never change it from update form */
            $login_int = (int)$employee["has_login_access"];

            /* ── Build new emp_code ──────────────────────────── */
            $prefix     = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $designation), 0, 3));
            $prefix     = str_pad($prefix, 3, "X");
            $num_part   = substr(str_pad((string)$employee_id, 3, "0", STR_PAD_LEFT), -3);
            $new_code   = $prefix . $num_part;

            /* ── Update linked user email/name/role if exists (never password) */
            if (!empty($user_id)) {
                $role = designation_to_role($designation);
                $upd_user = mysqli_prepare($conn,
                    "UPDATE users SET full_name = ?, user_email = ?, user_role = ? WHERE user_id = ?"
                );
                mysqli_stmt_bind_param($upd_user, "sssi", $full_name, $email, $role, $user_id);
                if (!mysqli_stmt_execute($upd_user)) {
                    throw new Exception("Failed to update linked login account.");
                }
                mysqli_stmt_close($upd_user);
            }

            /* ── OLD emp_code for outlet cleanup ─────────────── */
            $old_emp_code = $employee['emp_code'];

            /* ── Clear any outlet previously managed by this employee */
            if (!empty($old_emp_code)) {
                $clr = mysqli_prepare($conn,
                    "UPDATE outlets SET emp_code = NULL, manager_name = NULL WHERE emp_code = ?"
                );
                mysqli_stmt_bind_param($clr, "s", $old_emp_code);
                if (!mysqli_stmt_execute($clr)) {
                    throw new Exception("Failed to clear old outlet manager assignment.");
                }
                mysqli_stmt_close($clr);
            }

            /* ── Update employee row (has_login_access preserved from DB) ── */
            $upd_emp = mysqli_prepare($conn,
                "UPDATE employees
                 SET full_name        = ?,
                     phone_number     = ?,
                     email            = ?,
                     designation      = ?,
                     emp_code         = ?,
                     assigned_branch  = ?,
                     has_login_access = ?,
                     status           = ?,
                     salary           = ?,
                     address          = ?
                 WHERE employee_id    = ?"
            );
            mysqli_stmt_bind_param($upd_emp, "ssssssisssi",
                $full_name, $phone_number, $email, $designation,
                $new_code, $assigned_branch, $login_int, $status,
                $salary, $address, $employee_id
            );
            if (!mysqli_stmt_execute($upd_emp)) {
                throw new Exception("Failed to update employee.");
            }
            mysqli_stmt_close($upd_emp);

            /* ── Outlet manager sync ─────────────────────────── */
            $is_manager = (strtolower($designation) === 'manager');
            $is_active  = (strtolower($status) === 'active');

            if ($is_manager && $is_active && $outlet_id_raw > 0) {
                /* Assign new code as manager of selected outlet */
                $sync = mysqli_prepare($conn,
                    "UPDATE outlets SET emp_code = ?, manager_name = ? WHERE id = ?"
                );
                mysqli_stmt_bind_param($sync, "ssi", $new_code, $full_name, $outlet_id_raw);
                if (!mysqli_stmt_execute($sync)) {
                    throw new Exception("Failed to update outlet manager assignment.");
                }
                mysqli_stmt_close($sync);
            }
            /* If not manager or inactive: already cleared above — no further action needed */

            mysqli_commit($conn);
            header("Location: employee-management.php?success=updated");
            exit;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = $e->getMessage();
        }
    }

    /* ── Reflect submitted values in form on error ───────────── */
    if ($error_message !== "") {
        $employee["full_name"]       = $full_name;
        $employee["phone_number"]    = $phone_number;
        $employee["email"]           = $email;
        $employee["designation"]     = $designation;
        $employee["status"]          = $status;
        $employee["salary"]          = $salary;
        $employee["address"]         = $address;
        /* has_login_access stays from DB – not changed */
        /* Store submitted outlet_id for redisplay */
        $employee["_outlet_id_form"] = $outlet_id_raw;
    }
}

/* ── Compute outlet display for form ───────────────────────── */
if (isset($employee['_outlet_id_form'])) {
    /* Redisplay after error – use the submitted outlet id */
    $form_outlet_id = (int)$employee['_outlet_id_form'];
} else {
    /* Initial load – find outlet id by matching stored outlet_code */
    $form_outlet_id = 0;
    foreach ($outlet_options as $o) {
        if ($o['outlet_code'] === $employee['assigned_branch']) {
            $form_outlet_id = (int)$o['id'];
            break;
        }
    }
}

$form_outlet_label = 'Select branch';
foreach ($outlet_options as $o) {
    if ((int)$o['id'] === $form_outlet_id) {
        $form_outlet_label = $o['outlet_name'] . ' (' . $o['outlet_code'] . ')';
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Employee – Smart Inventory</title>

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
                            <h5 class="modal-title">Update Employee</h5>
                        </div>

                        <form method="POST" action="" autocomplete="off">
                            <div class="modal-body">
                                <div class="form-grid">

                                    <!-- Full Name -->
                                    <div class="form-group">
                                        <label class="form-label">Employee Full Name <span class="required-star">*</span></label>
                                        <input type="text" name="full_name" class="form-control"
                                               value="<?php echo htmlspecialchars($employee['full_name']); ?>" required>
                                    </div>

                                    <!-- Phone -->
                                    <div class="form-group">
                                        <label class="form-label">Phone Number <span class="required-star">*</span></label>
                                        <input type="text" name="phone_number" class="form-control"
                                               value="<?php echo htmlspecialchars($employee['phone_number']); ?>" required>
                                    </div>

                                    <!-- Email -->
                                    <div class="form-group">
                                        <label class="form-label">Email <span class="required-star">*</span></label>
                                        <input type="email" name="email" class="form-control"
                                               value="<?php echo htmlspecialchars($employee['email']); ?>" required>
                                    </div>

                                    <!-- Designation -->
                                    <div class="form-group">
                                        <label class="form-label">Designation <span class="required-star">*</span></label>
                                        <?php $cur_des = $employee['designation']; ?>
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
                                                <span><?php echo htmlspecialchars($form_outlet_label); ?></span>
                                                <i class="bi bi-chevron-down"></i>
                                            </div>
                                            <div class="custom-select-menu">
                                                <?php foreach ($outlet_options as $o) {
                                                    $sel = ((int)$o['id'] === $form_outlet_id) ? 'selected' : '';
                                                    $lbl = $o['outlet_name'] . ' (' . $o['outlet_code'] . ')';
                                                ?>
                                                <div class="custom-select-option <?php echo $sel; ?>"
                                                     data-value="<?php echo (int)$o['id']; ?>">
                                                    <?php echo htmlspecialchars($lbl); ?>
                                                </div>
                                                <?php } ?>
                                            </div>
                                            <input type="hidden" name="assigned_branch"
                                                   value="<?php echo $form_outlet_id > 0 ? $form_outlet_id : ''; ?>">
                                        </div>
                                    </div>

                                    <!-- Status -->
                                    <div class="form-group">
                                        <label class="form-label">Status <span class="required-star">*</span></label>
                                        <?php $cur_status = $employee['status']; ?>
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
                                               value="<?php echo htmlspecialchars($employee['salary']); ?>" required>
                                    </div>

                                    <!-- Has Login Access intentionally omitted from Update Employee -->
                                    <!-- *** NO PASSWORD FIELDS IN UPDATE EMPLOYEE *** -->

                                    <!-- Address -->
                                    <div class="form-group full-width">
                                        <label class="form-label">Address</label>
                                        <textarea name="address" class="form-control"><?php echo htmlspecialchars($employee['address'] ?? ''); ?></textarea>
                                    </div>

                                </div><!-- /.form-grid -->
                            </div><!-- /.modal-body -->

                            <div class="modal-footer">
                                <a href="employee-management.php" class="btn btn-cancel">Cancel</a>
                                <button type="submit" class="btn btn-save">Update Employee</button>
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
    });
});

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