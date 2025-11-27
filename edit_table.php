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

// Get and cast input
$table_id     = isset($_POST['table_id']) ? (int) $_POST['table_id'] : null;
$table_number = isset($_POST['table_number']) ? (int) $_POST['table_number'] : null;
$capacity     = isset($_POST['capacity']) ? (int) $_POST['capacity'] : null;
$price        = isset($_POST['price']) ? (float) $_POST['price'] : null;

if (empty($table_id) || empty($table_number) || empty($capacity) || empty($price)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit();
}

// Update table
$stmt = $conn->prepare("UPDATE tables SET table_number = ?, capacity = ?, price = ? WHERE table_id = ?");
if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . $conn->error]);
    exit();
}

// Corrected bind_param
$stmt->bind_param("iidi", $table_number, $capacity, $price, $table_id);

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to update table: ' . $stmt->error]);
    exit();
}
// Fetch updated row with availability
$sql = "
    SELECT 
        t.table_id,
        t.table_number,
        t.capacity,
        t.price,
        CASE 
            WHEN EXISTS (
                SELECT 1
                FROM walk_in_tables wt
                JOIN walk_ins w ON wt.walk_in_id = w.walk_in_id
                JOIN walk_ins_status s ON w.status_id = s.status_id
                WHERE wt.table_id = t.table_id
                  AND s.status_name = 'Reserved'
                  AND NOW() BETWEEN w.walk_in_datetime 
                               AND DATE_ADD(w.walk_in_datetime, INTERVAL 2 HOUR)
            ) 
            OR EXISTS (
                SELECT 1
                FROM reservation_tables rt
                JOIN reservations r ON rt.reservation_id = r.reservation_id
                JOIN reservation_status rs ON r.status_id = rs.status_id
                WHERE rt.table_id = t.table_id
                  AND rs.status_name = 'Reserved'
                  AND NOW() BETWEEN r.reservation_datetime 
                               AND DATE_ADD(r.reservation_datetime, INTERVAL 2 HOUR)
            )
            THEN 'Reserved'
            ELSE 'Available'
        END AS availability
    FROM tables t
    WHERE t.table_id = ?
    LIMIT 1
";

$fetch = $conn->prepare($sql);
$fetch->bind_param("i", $table_id);
$fetch->execute();
$result = $fetch->get_result()->fetch_assoc();

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Failed to fetch updated table.']);
    exit();
}

echo json_encode(array_merge(['success' => true], $result));

$stmt->close();
$fetch->close();
$conn->close();
?>
