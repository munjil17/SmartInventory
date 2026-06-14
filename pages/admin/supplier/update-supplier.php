<?php
$activePage = 'suppliers';
$pageTitle  = 'Update Supplier';
$pageParent = 'Supplier Management';
$pageChild  = 'Update Supplier';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

$error_message = "";

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) {
    header("Location: supplier-management.php?error=not_found");
    exit;
}

/* ── Load supplier ───────────────────────────────────────────── */
$fetch = mysqli_prepare($conn, "SELECT * FROM suppliers WHERE id = ?");
mysqli_stmt_bind_param($fetch, "i", $id);
mysqli_stmt_execute($fetch);
$supplier = mysqli_fetch_assoc(mysqli_stmt_get_result($fetch));
mysqli_stmt_close($fetch);

if (!$supplier) {
    header("Location: supplier-management.php?error=not_found");
    exit;
}

/* ── POST handling ──────────────────────────────────────────── */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    /* Only editable fields – supplier_name and supplier_code are NEVER updated */
    $phone_number = trim($_POST["phone_number"] ?? "");
    $email        = trim($_POST["email"]        ?? "");
    $address      = trim($_POST["address"]      ?? "");
    $city         = trim($_POST["city"]         ?? "");
    $status       = trim($_POST["status"]       ?? "");

    /* ── Validation ─────────────────────────────────────────── */
    if ($phone_number === "" || $address === "" || $city === "" || $status === "") {
        $error_message = "Please fill up all required fields.";
    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    }

    /* ── Update (no supplier_name, no supplier_code) ─────────── */
    if ($error_message === "") {
        $upd = mysqli_prepare($conn,
            "UPDATE suppliers
             SET phone_number  = ?,
                 email         = ?,
                 address       = ?,
                 city          = ?,
                 status        = ?,
                 updated_at    = CURRENT_TIMESTAMP
             WHERE id = ?"
        );
        mysqli_stmt_bind_param($upd, "sssssi",
            $phone_number, $email, $address, $city, $status, $id
        );

        if (mysqli_stmt_execute($upd)) {
            mysqli_stmt_close($upd);
            header("Location: supplier-management.php?success=updated");
            exit;
        } else {
            $error_message = "Update failed: " . mysqli_stmt_error($upd);
            mysqli_stmt_close($upd);
        }
    }

    /* Reflect submitted values on error */
    if ($error_message !== "") {
        $supplier["phone_number"] = $phone_number;
        $supplier["email"]        = $email;
        $supplier["address"]      = $address;
        $supplier["city"]         = $city;
        $supplier["status"]       = $status;
    }
}

$cur_status = $supplier['status'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Supplier – Smart Inventory</title>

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
                            <h5 class="modal-title">Update Supplier</h5>
                        </div>

                        <!-- Read-only supplier identity banner -->
                        <div class="supplier-identity-banner">
                            <div class="supplier-identity-icon">
                                <i class="bi bi-building"></i>
                            </div>
                            <div>
                                <div class="supplier-identity-name"><?php echo htmlspecialchars($supplier['supplier_name']); ?></div>
                                <div class="supplier-identity-code"><?php echo htmlspecialchars($supplier['supplier_code']); ?></div>
                            </div>
                        </div>

                        <form method="POST" action="" autocomplete="off">
                            <div class="modal-body">
                                <div class="form-grid">

                                    <!-- Phone Number -->
                                    <div class="form-group">
                                        <label class="form-label">Phone Number <span class="required-star">*</span></label>
                                        <input type="text" name="phone_number" class="form-control"
                                               placeholder="+880171234XXXX"
                                               value="<?php echo htmlspecialchars($supplier['phone_number']); ?>" required>
                                    </div>

                                    <!-- Email -->
                                    <div class="form-group">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control"
                                               placeholder="supplier@example.com"
                                               value="<?php echo htmlspecialchars($supplier['email']); ?>">
                                    </div>

                                    <!-- City -->
                                    <div class="form-group">
                                        <label class="form-label">City <span class="required-star">*</span></label>
                                        <input type="text" name="city" class="form-control"
                                               placeholder="Enter city"
                                               value="<?php echo htmlspecialchars($supplier['city']); ?>" required>
                                    </div>

                                    <!-- Status -->
                                    <div class="form-group">
                                        <label class="form-label">Status <span class="required-star">*</span></label>
                                        <div class="custom-select">
                                            <div class="custom-select-trigger">
                                                <span><?php echo htmlspecialchars($cur_status ?: 'Select status'); ?></span>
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
                                                  placeholder="Enter full address" required><?php echo htmlspecialchars($supplier['address']); ?></textarea>
                                    </div>

                                </div><!-- /.form-grid -->
                            </div><!-- /.modal-body -->

                            <div class="modal-footer">
                                <a href="supplier-management.php" class="btn btn-cancel">Cancel</a>
                                <button type="submit" class="btn btn-save">Update Supplier</button>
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