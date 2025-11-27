<?php
session_start();
require 'config.php';

// JSON response header
header('Content-Type: application/json');

// Validate session & method
if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access or invalid request.']);
    exit();
}

// Get input
$table_number = $_POST['table_number'] ?? null;
$capacity     = $_POST['capacity'] ?? null;
$price        = $_POST['price'] ?? null;

if (empty($table_number) || empty($capacity) || empty($price)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit();
}

// Insert the new table (default is "Available" until a reservation/walk-in occurs)
$stmt = $conn->prepare("INSERT INTO tables (table_number, capacity, price) VALUES (?, ?, ?)");
if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . $conn->error]);
    exit();
}

$stmt->bind_param("iid", $table_number, $capacity, $price);

if ($stmt->execute()) {
    // Newly added tables are always available at the time of creation
    echo json_encode([
        'success'       => true,
        'table_id'      => $stmt->insert_id,
        'table_number'  => $table_number,
        'capacity'      => $capacity,
        'price'         => $price,
        'availability'  => 'Available'
    ]);
} else {
    if ($conn->errno == 1062) { 
        echo json_encode(['success' => false, 'message' => 'Table number ' . htmlspecialchars($table_number) . ' already exists.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add table: ' . $stmt->error]);
    }
}

$stmt->close();
$conn->close();
?>
