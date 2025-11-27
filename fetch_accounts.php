<?php
require 'config.php';

$search = $_GET['search'] ?? '';
$role   = (int) ($_GET['role'] ?? 0);

$sql = "SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone, u.status, r.role_name
        FROM users u
        JOIN roles r ON u.role_id = r.role_id
        WHERE (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)
        AND u.role_id IN (1,2,3)";

$params = ["%$search%", "%$search%", "%$search%"];
$types  = "sss";

if ($role !== 0) {
    $sql .= " AND u.role_id = ?";
    $params[] = $role;
    $types .= "i";
}

$sql .= " ORDER BY u.first_name, u.last_name";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

$stmt->close();

header('Content-Type: application/json');
echo json_encode($users);

?>