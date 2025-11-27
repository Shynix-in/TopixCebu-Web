<?php
require 'config.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$status = isset($_GET['status']) ? (int)$_GET['status'] : 0;

$sql = "
    SELECT m.menu_id, m.menu_pic, m.menu_item, m.description, m.price, 
           c.category_name, m.category_id, 
           s.status_name, m.status_id
    FROM menu m
    LEFT JOIN menu_category c ON m.category_id = c.category_id
    LEFT JOIN menu_status s ON m.status_id = s.status_id
    WHERE 1=1
";

// Search filter
if ($search !== '') {
    $safeSearch = $conn->real_escape_string($search);
    $sql .= " AND (m.menu_item LIKE '%$safeSearch%' OR m.description LIKE '%$safeSearch%')";
}

// Category filter
if ($category > 0) {
    $sql .= " AND m.category_id = $category";
}

// Status filter
if ($status > 0) {
    $sql .= " AND m.status_id = $status";
}

$sql .= " ORDER BY m.menu_item ASC";

$result = $conn->query($sql);
$menuItems = [];

while ($row = $result->fetch_assoc()) {
    $menuItems[] = $row;
}

header('Content-Type: application/json');
echo json_encode($menuItems);
?>
