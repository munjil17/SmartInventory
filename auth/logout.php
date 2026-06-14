<?php

require_once "../config.php";

if (!empty($_COOKIE[REMEMBER_ME_COOKIE]) && remember_tokens_table_exists()) {
    $parts = explode(':', $_COOKIE[REMEMBER_ME_COOKIE], 2);

    if (count($parts) === 2 && $parts[0] !== '') {
        $stmt = $conn->prepare("DELETE FROM remember_tokens WHERE selector = ?");
        if ($stmt) {
            $stmt->bind_param("s", $parts[0]);
            $stmt->execute();
            $stmt->close();
        }
    }
}

setcookie(REMEMBER_ME_COOKIE, '', [
    'expires' => time() - 3600,
    'path' => '/SmartInventory/',
    'httponly' => true,
    'samesite' => 'Lax',
]);

$_SESSION = [];

if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

redirect_to("index.php");

?>
