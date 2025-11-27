<?php
require 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $menu_id = $_POST['menu_id'] ?? 0;
    $menu_pic = $_POST['menu_pic'] ?? '';
    $menu_item = $_POST['menu_item'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = $_POST['price'] ?? 0;
    $category_id = $_POST['category_id'] ?? 0;
    $status_id = $_POST['status_id'] ?? 1;

    if (empty($menu_id) || empty($menu_item) || empty($price) || empty($category_id)) {
        echo json_encode(["success" => false, "error" => "Required fields missing."]);
        exit();
    }

    $stmt = $conn->prepare("UPDATE menu SET menu_pic=?, menu_item=?, description=?, price=?, category_id=?, status_id=? WHERE menu_id=?");
    $stmt->bind_param("sssdiii", $menu_pic, $menu_item, $description, $price, $category_id, $status_id, $menu_id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $conn->error]);
    }

    $stmt->close();
} else {
    echo json_encode(["success" => false, "error" => "Invalid request"]);
}
