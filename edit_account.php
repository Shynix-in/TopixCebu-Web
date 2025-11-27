<?php
session_start();
require 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit();
}

// Restrict access: only super admin, admin, staff
if (!in_array($_SESSION['role_id'], [1, 2, 3])) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Access denied"]);
    exit();
}

// Only handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = intval($_POST['user_id'] ?? 0);
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    // Basic validation
    if (empty($user_id) || empty($first_name) || empty($last_name) || empty($email)) {
        echo json_encode(["success" => false, "message" => "Required fields missing"]);
        exit();
    }

    // Check if email is already taken by another user
    $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
    $check->bind_param("si", $email, $user_id);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "Email already exists"]);
        exit();
    }

    // Update query without the role_id field
    $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=? WHERE user_id=?");
    $stmt->bind_param("ssssi", $first_name, $last_name, $email, $phone, $user_id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Account updated successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Database error: " . $stmt->error]);
    }

    $stmt->close();
    $check->close();
    exit();
}

// If not POST
http_response_code(405);
echo json_encode(["success" => false, "message" => "Method not allowed"]);
exit();