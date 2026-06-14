<?php
$activePage = 'suppliers';
$pageTitle  = 'Add Supplier';
$pageParent = 'Supplier Management';
$pageChild  = 'Add Supplier';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

$error_message = "";

/* ── POST handling ──────────────────────────────────────────── */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $supplier_name = trim($_POST["supplier_name"] ?? "");
    $phone_number  = trim($_POST["phone_number"]  ?? "");
    $email         = trim($_POST["email"]         ?? "");
    $address       = trim($_POST["address"]       ?? "");
    $city          = trim($_POST["city"]          ?? "");
    $status        = trim($_POST["status"]        ?? "");

    /* ── Validation ─────────────────────────────────────────── */
    if (
        $supplier_name === "" || $phone_number === "" ||
        $address === "" || $city === "" || $status === ""
    ) {
        $error_message = "Please fill up all required fields.";
    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    }

    /* ── Insert with auto-generated supplier_code ───────────── */
    if ($error_message === "") {
        mysqli_begin_transaction($conn);
        try {
            /* Step 1: Insert with a temporary unique code */
            $tmp_code  = "TMP-" . time() . rand(10, 99);

            $ins = mysqli_prepare($conn,
                "INSERT INTO suppliers
                    (supplier_name, supplier_code, phone_number, email, address, city, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($ins, "sssssss",
                $supplier_name, $tmp_code, $phone_number,
                $email, $address, $city, $status
            );
            if (!mysqli_stmt_execute($ins)) {
                throw new Exception("Insert failed: " . mysqli_stmt_error($ins));
            }
            $new_id = mysqli_insert_id($conn);
            mysqli_stmt_close($ins);

            /* Step 2: Build final supplier_code: first-3-letters-lowercase + "-" + 3-digit id */
            $prefix      = strtolower(substr(preg_replace('/[^A-Za-z]/', '', $supplier_name), 0, 3));
            $prefix      = str_pad($prefix, 3, "x");
            $final_code  = $prefix . "-" . str_pad((string)$new_id, 3, "0", STR_PAD_LEFT);

            /* Step 3: Update with real code */
            $upd = mysqli_prepare($conn, "UPDATE suppliers SET supplier_code = ? WHERE id = ?");
            mysqli_stmt_bind_param($upd, "si", $final_code, $new_id);
            if (!mysqli_stmt_execute($upd)) {
                throw new Exception("Failed to set supplier code.");
            }
            mysqli_stmt_close($upd);

            mysqli_commit($conn);
            header("Location: supplier-management.php?success=added");
            exit;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = $e->getMessage();
        }
    }
}

$post          = $_POST ?? [];
$cur_status    = $post['status'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Supplier – Smart Inventory</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/supplier-management.css?v=6">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content supplier-page">

            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger alert-message mb-4"><?php echo htmlspecialchars($error_message); ?></div>
            <?php } ?>

            <div class="add-supplier-modal">
                <div class="modal-dialog modal-dialog-centered modal-lg" style="max-width:900px; margin:0 auto;">
                    <div class="modal-content">

                        <!-- HEADER – no X button -->
                        <div class="modal-header no-close-header">
                            <h5 class="modal-title">Add New Supplier</h5>
                        </div>

                        <form method="POST" action="" autocomplete="off">
                            <div class="modal-body">
                                <div class="form-grid">

                                    <!-- Supplier Name -->
                                    <div class="form-group">
                                        <label class="form-label">Supplier Name <span class="required-star">*</span></label>
                                        <input type="text" name="supplier_name" class="form-control"
                                               placeholder="Enter supplier name"
                                               value="<?php echo htmlspecialchars($post['supplier_name'] ?? ''); ?>" required>
                                    </div>

                                    <!-- Phone Number -->
                                    <div class="form-group">
                                        <label class="form-label">Phone Number <span class="required-star">*</span></label>
                                        <input type="text" name="phone_number" class="form-control"
                                               placeholder="+880171234XXXX"
                                               value="<?php echo htmlspecialchars($post['phone_number'] ?? ''); ?>" required>
                                    </div>

                                    <!-- Email -->
                                    <div class="form-group">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control"
                                               placeholder="supplier@example.com"
                                               value="<?php echo htmlspecialchars($post['email'] ?? ''); ?>">
                                    </div>

                                    <!-- City -->
                                    <div class="form-group">
                                        <label class="form-label">City <span class="required-star">*</span></label>
                                        <input type="text" name="city" class="form-control"
                                               placeholder="Enter city"
                                               value="<?php echo htmlspecialchars($post['city'] ?? ''); ?>" required>
                                    </div>

                                    <!-- Status -->
                                    <div class="form-group">
                                        <label class="form-label">Status <span class="required-star">*</span></label>
                                        <div class="custom-select">
                                            <div class="custom-select-trigger">
                                                <span><?php echo $cur_status !== '' ? htmlspecialchars($cur_status) : 'Select status'; ?></span>
                                                <i class="bi bi-chevron-down"></i>
                                            </div>
                                            <div class="custom-select-menu">
                                                <div class="custom-select-option <?php echo ($cur_status === 'Active') ? 'selected' : ''; ?>" data-value="Active">Active</div>
                                                <div class="custom-select-option <?php echo ($cur_status === 'Inactive') ? 'selected' : ''; ?>" data-value="Inactive">Inactive</div>
                                            </div>
                                            <input type="hidden" name="status" value="<?php echo htmlspecialchars($cur_status); ?>">
                                        </div>
                                    </div>

                                    
                                    <!-- Address -->
                                    <div class="form-group full-width">
                                        <label class="form-label">Address <span class="required-star">*</span></label>
                                        <textarea name="address" class="form-control"
                                                  placeholder="Enter full address" required><?php echo htmlspecialchars($post['address'] ?? ''); ?></textarea>
                                    </div>

                                </div><!-- /.form-grid -->
                            </div><!-- /.modal-body -->

                            <div class="modal-footer">
                                <a href="supplier-management.php" class="btn btn-cancel">Cancel</a>
                                <button type="submit" class="btn btn-save">Save Supplier</button>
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
/* ── Custom select ─────────────────────────────────────────── */
document.addEventListener('click', function(e) {
    document.querySelectorAll('.custom-select').forEach(function(cs) {
        if (!cs.contains(e.target)) cs.classList.remove('open');
    });
});
document.querySelectorAll('.custom-select-trigger').forEach(function(trigger) {
    trigger.addEventListener('click', function() {
        var p = this.closest('.custom-select');
        var wasOpen = p.classList.contains('open');
        document.querySelectorAll('.custom-select').forEach(function(cs) { cs.classList.remove('open'); });
        if (!wasOpen) p.classList.add('open');
    });
});
document.querySelectorAll('.custom-select-option').forEach(function(opt) {
    opt.addEventListener('click', function() {
        var cs = this.closest('.custom-select');
        var span = cs.querySelector('.custom-select-trigger span');
        var hidden = cs.querySelector('input[type="hidden"]');
        cs.querySelectorAll('.custom-select-option').forEach(function(o) { o.classList.remove('selected'); });
        this.classList.add('selected');
        hidden.value = this.getAttribute('data-value');
        span.textContent = this.textContent.trim();
        cs.classList.remove('open');
    });
});

/* ── Auto-hide alert ────────────────────────────────────────── */
setTimeout(function() {
    var box = document.querySelector('.alert-message');
    if (box) {
        box.style.transition = 'opacity 0.3s ease';
        box.style.opacity = '0';
        setTimeout(function() { box.remove(); }, 300);
    }
}, 5000);
</script>

</body>
</html>