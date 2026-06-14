<?php
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET["category_id"])) {
    $category_id = $_GET["category_id"];
    
    if ($category_id === 'all') {
        $sql = "SELECT id, subcategory_name FROM product_subcategories WHERE status = 'Active' ORDER BY subcategory_name ASC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        $subcategories = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $subcategories[] = [
                'id' => (int)$row['id'],
                'subcategory_name' => $row['subcategory_name']
            ];
        }
        
        echo json_encode([
            "success" => true,
            "subcategories" => $subcategories
        ]);
        exit;
    } elseif ((int)$category_id > 0) {
        $category_id = (int)$category_id;
        $sql = "SELECT id, subcategory_name FROM product_subcategories WHERE category_id = ? AND status = 'Active' ORDER BY subcategory_name ASC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $category_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        $subcategories = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $subcategories[] = [
                'id' => (int)$row['id'],
                'subcategory_name' => $row['subcategory_name']
            ];
        }
        
        echo json_encode([
            "success" => true,
            "subcategories" => $subcategories
        ]);
        exit;
    }
}

echo json_encode([
    "success" => false,
    "subcategories" => []
]);
exit;
?>
