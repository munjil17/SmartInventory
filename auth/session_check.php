<?php

if (!defined('BASE_URL')) {
    require_once __DIR__ . "/../config.php";
}

if (
    empty($_SESSION['logged_in']) ||
    empty($_SESSION['user_id']) ||
    empty($_SESSION['user_role'])
) {
    redirect_to("index.php");
}

if (isset($allowed_roles) && is_array($allowed_roles)) {
    if (!in_array($_SESSION['user_role'], $allowed_roles, true)) {
        redirect_to(get_role_dashboard($_SESSION['user_role']));
    }
}

?>
