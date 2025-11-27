<?php
require 'config.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve POST data with defaults
    $menu_item = $_POST['menu_item'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = isset($_POST['price']) ? (float)$_POST['price'] : 0;
    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $status_id = isset($_POST['status_id']) ? (int)$_POST['status_id'] : 1; // default available
    $menu_pic = ''; // default empty

    // Validate required fields
    if (empty($menu_item) || $price <= 0 || $category_id <= 0) {
        echo json_encode(["success" => false, "error" => "Required fields missing or invalid."]);
        exit();
    }

    // Handle file upload
    if (!empty($_FILES['menu_pic']['name'])) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true); // create directory if it doesn't exist
        }

        $fileName = basename($_FILES["menu_pic"]["name"]);
        $targetFilePath = $targetDir . $fileName;

        if (move_uploaded_file($_FILES["menu_pic"]["tmp_name"], $targetFilePath)) {
            $menu_pic = $fileName; // Save only the filename
        } else {
            echo json_encode(["success" => false, "error" => "Image upload failed."]);
            exit();
        }
    }

    // Prepare and execute statement
    $stmt = $conn->prepare("INSERT INTO menu (menu_pic, menu_item, description, price, category_id, status_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssiii", $menu_pic, $menu_item, $description, $price, $category_id, $status_id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }

    $stmt->close();

} else {
    echo json_encode(["success" => false, "error" => "Invalid request method."]);
}
