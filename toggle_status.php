<?php
require 'config.php';

if (!isset($_POST['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing user ID']);
    exit;
}

$user_id = intval($_POST['user_id']);

// Get current status
$res = $conn->query("SELECT status FROM users WHERE user_id = $user_id");
if (!$res || $res->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

$row = $res->fetch_assoc();
$newStatus = ($row['status'] === 'disabled') ? 'active' : 'disabled';

// Update status
if ($conn->query("UPDATE users SET status = '$newStatus' WHERE user_id = $user_id")) {
    echo json_encode(['success' => true, 'message' => 'User ' . ($newStatus === 'disabled' ? 'disabled' : 'enabled') . ' successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Database update failed']);
}
?>
