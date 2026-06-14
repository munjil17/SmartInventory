<?php
$activePage = 'outlets';
$pageTitle = 'Update Outlet';
$pageParent = 'Outlet Management';
$pageChild = 'Update Outlet';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

$error_message = "";

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) {
    header("Location: outlet-management.php?error=not_found");
    exit;
}

$fetch_sql = "SELECT * FROM outlets WHERE id = ?";
$fetch_stmt = mysqli_prepare($conn, $fetch_sql);
mysqli_stmt_bind_param($fetch_stmt, "i", $id);
mysqli_stmt_execute($fetch_stmt);
$result = mysqli_stmt_get_result($fetch_stmt);
$outlet = mysqli_fetch_assoc($result);
mysqli_stmt_close($fetch_stmt);

if (!$outlet) {
    header("Location: outlet-management.php?error=not_found");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $outlet_name = trim($_POST["outlet_name"] ?? "");
    $location_address = trim($_POST["location_address"] ?? "");
    $phone_number = trim($_POST["phone_number"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $status = trim($_POST["status"] ?? "");

    if (
        $outlet_name === "" ||
        $location_address === "" ||
        $phone_number === "" ||
        $email === "" ||
        $status === "" ||
        !in_array($status, ['Active', 'Inactive', 'Closed'])
    ) {
        $error_message = "Please fill up all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    }

    if ($error_message === "") {
        $update_sql = "UPDATE outlets
                       SET outlet_name = ?,
                           location_address = ?,
                           phone_number = ?,
                           email = ?,
                           status = ?,
                           updated_at = CURRENT_TIMESTAMP
                       WHERE id = ?";

        $update_stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param(
            $update_stmt,
            "sssssi",
            $outlet_name,
            $location_address,
            $phone_number,
            $email,
            $status,
            $id
        );

        if (mysqli_stmt_execute($update_stmt)) {
            header("Location: outlet-management.php?success=updated");
            exit;
        } else {
            $error_message = "Update failed: " . mysqli_stmt_error($update_stmt);
        }

        mysqli_stmt_close($update_stmt);
    }

    if ($error_message !== "") {
        $outlet["outlet_name"] = $outlet_name;
        $outlet["location_address"] = $location_address;
        $outlet["phone_number"] = $phone_number;
        $outlet["email"] = $email;
        $outlet["status"] = $status;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Outlet</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/outlet-management.css?v=7">
</head>
<body>

<div class="dashboard-layout">

    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">

        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content outlet-page">

            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger alert-message mb-4"><?php echo $error_message; ?></div>
            <?php } ?>

            <div class="add-outlet-modal">
                <div class="modal-dialog modal-dialog-centered modal-lg" style="max-width: 900px; margin: 0 auto;">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Update Outlet</h5>
                        </div>

                        <form method="POST" action="">
                            <div class="modal-body">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label">Outlet Name <span class="required-star">*</span></label>
                                        <input type="text" name="outlet_name" class="form-control" value="<?php echo htmlspecialchars($outlet['outlet_name']); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Phone Number <span class="required-star">*</span></label>
                                        <input type="text" name="phone_number" class="form-control" value="<?php echo htmlspecialchars($outlet['phone_number']); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Email <span class="required-star">*</span></label>
                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($outlet['email']); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Status <span class="required-star">*</span></label>
                                        <?php $post_status = $outlet['status'] ?? 'Active'; ?>
                                        <div class="custom-select" id="customStatusSelect">
                                            <div class="custom-select-trigger">
                                                <span><?php echo htmlspecialchars($post_status); ?></span>
                                                <i class="bi bi-chevron-down"></i>
                                            </div>
                                            <div class="custom-select-menu">
                                                <div class="custom-select-option <?php echo ($post_status === 'Active') ? 'selected' : ''; ?>" data-value="Active">Active</div>
                                                <div class="custom-select-option <?php echo ($post_status === 'Inactive') ? 'selected' : ''; ?>" data-value="Inactive">Inactive</div>
                                                <div class="custom-select-option <?php echo ($post_status === 'Closed') ? 'selected' : ''; ?>" data-value="Closed">Closed</div>
                                            </div>
                                            <input type="hidden" name="status" value="<?php echo htmlspecialchars($post_status); ?>" required>
                                        </div>
                                    </div>

                                    <div class="form-group full-width">
                                        <label class="form-label">Location / Address <span class="required-star">*</span></label>
                                        <textarea name="location_address" class="form-control" required><?php echo htmlspecialchars($outlet['location_address']); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="modal-footer">
                                <a href="outlet-management.php" class="btn btn-cancel">Cancel</a>
                                <button type="submit" class="btn btn-save">Update Outlet</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/outlet-management.js"></script>
<script>
document.addEventListener('click', function(e) {
    const customSelects = document.querySelectorAll('.custom-select');
    customSelects.forEach(select => {
        if (!select.contains(e.target)) {
            select.classList.remove('open');
        }
    });
});

document.querySelectorAll('.custom-select-trigger').forEach(trigger => {
    trigger.addEventListener('click', function() {
        this.parentElement.classList.toggle('open');
    });
});

document.querySelectorAll('.custom-select-option').forEach(option => {
    option.addEventListener('click', function() {
        const select = this.closest('.custom-select');
        const triggerSpan = select.querySelector('.custom-select-trigger span');
        const hiddenInput = select.querySelector('input[type="hidden"]');
        
        select.querySelectorAll('.custom-select-option').forEach(opt => opt.classList.remove('selected'));
        this.classList.add('selected');
        
        const val = this.getAttribute('data-value');
        triggerSpan.textContent = this.textContent;
        hiddenInput.value = val;
        
        select.classList.remove('open');
    });
});

setTimeout(() => {
    const alertBox = document.querySelector('.alert-message');
    if (alertBox) {
        alertBox.style.transition = 'opacity 0.3s ease';
        alertBox.style.opacity = '0';
        setTimeout(() => alertBox.remove(), 300);
    }
}, 5000);
</script>

</body>
</html>