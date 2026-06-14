<?php
$activePage = 'outlets';
$pageTitle = 'Add Outlet';
$pageParent = 'Outlet Management';
$pageChild = 'Add Outlet';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $outlet_name = trim($_POST["outlet_name"] ?? "");
    $location_address = trim($_POST["location_address"] ?? "");
    $city = trim($_POST["city"] ?? "");
    $phone_number = trim($_POST["phone_number"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $status = trim($_POST["status"] ?? "");

    if (
        $outlet_name === "" ||
        $location_address === "" ||
        $city === "" ||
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
        mysqli_begin_transaction($conn);
        try {
            $tempCode = 'TEMP-' . uniqid();
            
            $insert_sql = "INSERT INTO outlets (
                                outlet_name,
                                outlet_code,
                                location_address,
                                city,
                                phone_number,
                                email,
                                emp_code,
                                manager_name,
                                status,
                                opening_date
                            ) VALUES (?, ?, ?, ?, ?, ?, NULL, NULL, ?, CURDATE())";

            $insert_stmt = mysqli_prepare($conn, $insert_sql);
            if (!$insert_stmt) {
                throw new Exception("Insert query preparation failed.");
            }

            mysqli_stmt_bind_param(
                $insert_stmt,
                "sssssss",
                $outlet_name,
                $tempCode,
                $location_address,
                $city,
                $phone_number,
                $email,
                $status
            );

            if (!mysqli_stmt_execute($insert_stmt)) {
                throw new Exception("Insert failed: " . mysqli_stmt_error($insert_stmt));
            }

            $insertedId = mysqli_insert_id($conn);
            mysqli_stmt_close($insert_stmt);

            $cleanName = preg_replace('/[^a-zA-Z0-9]/', '', $outlet_name);
            $prefix = strtolower(substr($cleanName, 0, 3));
            $prefix = str_pad($prefix, 3, 'x');
            $idPart = str_pad($insertedId, 3, '0', STR_PAD_LEFT);
            $finalCode = $prefix . '-' . $idPart;

            $update_sql = "UPDATE outlets SET outlet_code = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            if (!$update_stmt) {
                throw new Exception("Update query preparation failed.");
            }

            mysqli_stmt_bind_param($update_stmt, "si", $finalCode, $insertedId);
            
            if (!mysqli_stmt_execute($update_stmt)) {
                throw new Exception("Update failed: " . mysqli_stmt_error($update_stmt));
            }
            mysqli_stmt_close($update_stmt);

            mysqli_commit($conn);
            header("Location: outlet-management.php?success=added");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Outlet</title>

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
                            <h5 class="modal-title">Add New Outlet</h5>
                        </div>

                        <form method="POST" action="">
                            <div class="modal-body">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label">Outlet Name <span class="required-star">*</span></label>
                                        <input type="text" name="outlet_name" class="form-control" value="<?php echo htmlspecialchars($_POST['outlet_name'] ?? ''); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">City <span class="required-star">*</span></label>
                                        <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Phone Number <span class="required-star">*</span></label>
                                        <input type="text" name="phone_number" class="form-control" value="<?php echo htmlspecialchars($_POST['phone_number'] ?? ''); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Email <span class="required-star">*</span></label>
                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Status <span class="required-star">*</span></label>
                                        <?php $post_status = $_POST['status'] ?? ''; ?>
                                        <div class="custom-select" id="customStatusSelect">
                                            <div class="custom-select-trigger">
                                                <span><?php echo $post_status ? htmlspecialchars($post_status) : 'Select status'; ?></span>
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
                                        <textarea name="location_address" class="form-control" required><?php echo htmlspecialchars($_POST['location_address'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="modal-footer">
                                <a href="outlet-management.php" class="btn btn-cancel">Cancel</a>
                                <button type="submit" class="btn btn-save">Save Outlet</button>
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